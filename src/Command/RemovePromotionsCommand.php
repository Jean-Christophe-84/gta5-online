<?php

namespace App\Command;

use App\Enum\BackgroundJob;
use App\Repository\AbstractRepository;
use App\Repository\ConfigurationRepository;
use App\Repository\PropertyAcquisitionRepository;
use App\Repository\PropertyPropertyAcquisitionRepository;
use App\Repository\PropertyRepository;
use App\Repository\VehicleAcquisitionRepository;
use App\Repository\VehicleRepository;
use App\Repository\VehicleVehicleAcquisitionRepository;
use App\Repository\WeaponAcquisitionRepository;
use App\Repository\WeaponRepository;
use App\Repository\WeaponWeaponAcquisitionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name       : 'RemovePromotionsCommand',
    description: 'Remove promotions from properties, vehicles and weapons',
    aliases    : ['promotions:remove']
)]
class RemovePromotionsCommand extends Command
{
    public function __construct(
        private readonly ConfigurationRepository $configurationRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly PropertyAcquisitionRepository $propertyAcquisitionRepository,
        private readonly PropertyPropertyAcquisitionRepository $propertyPropertyAcquisitionRepository,
        private readonly PropertyRepository $propertyRepository,
        private readonly VehicleAcquisitionRepository $vehicleAcquisitionRepository,
        private readonly VehicleRepository $vehicleRepository,
        private readonly VehicleVehicleAcquisitionRepository $vehicleVehicleAcquisitionRepository,
        private readonly WeaponAcquisitionRepository $weaponAcquisitionRepository,
        private readonly WeaponRepository $weaponRepository,
        private readonly WeaponWeaponAcquisitionRepository $weaponWeaponAcquisitionRepository,
    ) {
        parent::__construct(AsCommand::class);
    }

    /**
     * @throws \Exception
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $configuration = $this->configurationRepository->get();

        $promotionLinksByType = [];
        $types = $this->getTypes();

        foreach ($types as $label => [$acquisitionRepository, $acquisitionField, $linkRepository]) {
            if (empty($promotionAcquisitions = $acquisitionRepository->findBy(['promotion' => true]))) {
                throw new \Exception(sprintf('Unable to find a promotion acquisition for %s', $label));
            }

            $promotionLinksByType[$label] = $linkRepository->findBy([$acquisitionField => $promotionAcquisitions]);

            $output->writeln(sprintf('%s: %d discounted item(s)', ucfirst($label), count($promotionLinksByType[$label])));
        }

        $numberDatas = array_sum(array_map(count(...), $promotionLinksByType));
        $i = 1;

        $progressBar = new ProgressBar($output, $numberDatas);
        $progressBar->setFormat('debug');

        foreach ($promotionLinksByType as $label => $promotionLinks) {
            [, , $linkRepository, $ownerField] = $types[$label];

            foreach ($promotionLinks as $promotionLink) {
                $owner = $promotionLink->{'get'.ucfirst($ownerField)}();

                $this->entityManager->remove($promotionLink);
                $owner->setDiscountedPercentage(null);

                $this->entityManager->persist($owner);
                $this->entityManager->flush();

                $position = 1;

                foreach ($linkRepository->findBy([$ownerField => $owner], ['position' => 'ASC']) as $remainingLink) {
                    $remainingLink->setPosition($position);

                    $this->entityManager->persist($remainingLink);

                    ++$position;
                }

                if ($numberDatas > 0 && round(($i / $numberDatas) * 100) > 0) {
                    $configuration->setPercentage(BackgroundJob::PROMOTIONS, (int) round(($i / $numberDatas) * 100));
                }

                $this->configurationRepository->save($configuration);

                ++$i;

                $progressBar->advance();
            }
        }

        $progressBar->finish();

        $this->propertyRepository->clearDiscountedPercentages();
        $this->vehicleRepository->clearDiscountedPercentages();
        $this->weaponRepository->clearDiscountedPercentages();

        $configuration->setPercentage(BackgroundJob::PROMOTIONS, 0);

        $this->configurationRepository->save($configuration);

        $output->writeln('');

        return Command::SUCCESS;
    }

    /**
     * @return array<string, array{AbstractRepository<covariant object>, string, AbstractRepository<covariant object>, string}>
     */
    private function getTypes(): array
    {
        return [
            'properties' => [$this->propertyAcquisitionRepository, 'propertyAcquisition', $this->propertyPropertyAcquisitionRepository, 'property'],
            'vehicles' => [$this->vehicleAcquisitionRepository, 'vehicleAcquisition', $this->vehicleVehicleAcquisitionRepository, 'vehicle'],
            'weapons' => [$this->weaponAcquisitionRepository, 'weaponAcquisition', $this->weaponWeaponAcquisitionRepository, 'weapon'],
        ];
    }
}
