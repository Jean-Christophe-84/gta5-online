<?php

namespace App\Command;

use App\Entity\DeliveryMethod;
use App\Entity\Locale;
use App\Entity\ModificationLocation;
use App\Entity\StorageLocation;
use App\Entity\Vehicle;
use App\Entity\VehicleAcquisition;
use App\Entity\VehicleClass;
use App\Entity\VehicleDeliveryMethod;
use App\Entity\VehicleDrivetrain;
use App\Entity\VehicleLocale;
use App\Entity\VehicleManufacturer;
use App\Entity\VehicleModificationLocation;
use App\Entity\VehicleStorageLocation;
use App\Entity\VehicleVehicle;
use App\Entity\VehicleVehicleAcquisition;
use App\Entity\VehicleVehicleClass;
use App\Enum\BackgroundJob;
use App\Helper\VehicleHelper;
use App\Repository\AbstractRepository;
use App\Repository\ConfigurationRepository;
use App\Repository\DeliveryMethodRepository;
use App\Repository\LocaleRepository;
use App\Repository\ModificationLocationRepository;
use App\Repository\StorageLocationRepository;
use App\Repository\VehicleAcquisitionRepository;
use App\Repository\VehicleClassRepository;
use App\Repository\VehicleDeliveryMethodRepository;
use App\Repository\VehicleDrivetrainRepository;
use App\Repository\VehicleLocaleRepository;
use App\Repository\VehicleManufacturerRepository;
use App\Repository\VehicleModificationLocationRepository;
use App\Repository\VehicleRepository;
use App\Repository\VehicleStorageLocationRepository;
use App\Repository\VehicleVehicleAcquisitionRepository;
use App\Repository\VehicleVehicleClassRepository;
use App\Repository\VehicleVehicleRepository;
use App\Service\GtaBaseImporter;
use App\Service\GtaBaseReader;
use App\Service\LinkSynchronizer;
use DeepL\DeepLException;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name       : 'GetVehiclesCommand',
    description: 'Get vehicles from GTABase',
    aliases    : ['vehicles:get']
)]
class GetVehiclesCommand extends Command
{
    public const float KILOMETERS_PER_MILE = 1.609344;

    public function __construct(
        private readonly ConfigurationRepository $configurationRepository, private readonly DeliveryMethodRepository $deliveryMethodRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly GtaBaseImporter $gtaBaseImporter, private readonly GtaBaseReader $gtaBaseReader,
        private readonly LinkSynchronizer $linkSynchronizer, private readonly LocaleRepository $localeRepository,
        private readonly ModificationLocationRepository $modificationLocationRepository,
        private readonly StorageLocationRepository $storageLocationRepository,
        private readonly VehicleAcquisitionRepository $vehicleAcquisitionRepository, private readonly VehicleClassRepository $vehicleClassRepository,
        private readonly VehicleDeliveryMethodRepository $vehicleDeliveryMethodRepository,
        private readonly VehicleDrivetrainRepository $vehicleDrivetrainRepository, private readonly VehicleHelper $vehicleHelper,
        private readonly VehicleLocaleRepository $vehicleLocaleRepository,
        private readonly VehicleManufacturerRepository $vehicleManufacturerRepository,
        private readonly VehicleModificationLocationRepository $vehicleModificationLocationRepository,
        private readonly VehicleRepository $vehicleRepository, private readonly VehicleStorageLocationRepository $vehicleStorageLocationRepository,
        private readonly VehicleVehicleAcquisitionRepository $vehicleVehicleAcquisitionRepository,
        private readonly VehicleVehicleClassRepository $vehicleVehicleClassRepository,
        private readonly VehicleVehicleRepository $vehicleVehicleRepository,
    ) {
        parent::__construct(AsCommand::class);
    }

    /**
     * @throws DoctrineDBALException|\Exception
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $configuration = $this->configurationRepository->get();
        $urls = $this->vehicleHelper->getUrls();
        $localesDb = $this->localeRepository->findAll();
        $numberDatas = count($urls);
        $i = 1;

        $progressBar = new ProgressBar($output, $numberDatas);
        $progressBar->setFormat('debug');

        foreach ($urls as $url) {
            $this->processVehicleItem($url, $localesDb);

            if ($numberDatas > 0 && round(($i / $numberDatas) * 100) > 0) {
                $configuration->setPercentage(BackgroundJob::VEHICLES, (int) round(($i / $numberDatas) * 100));
            }

            $this->configurationRepository->save($configuration);

            ++$i;

            $progressBar->advance();
        }

        $progressBar->finish();

        $configuration->setPercentage(BackgroundJob::VEHICLES, 0);

        $this->configurationRepository->save($configuration);

        $output->writeln('');

        return Command::SUCCESS;
    }

    /**
     * @param Locale[] $localesDb
     *
     * @throws \Exception
     */
    private function processVehicleItem(string $url, array $localesDb): void
    {
        $xpath = $this->gtaBaseReader->load(file_get_contents($url));
        $name = $this->gtaBaseReader->getName($xpath);
        $vehicle = $this->vehicleRepository->findOneBy(['name' => $name]);

        if (!$this->gtaBaseReader->isGtaOnline($xpath)) {
            if ($vehicle instanceof Vehicle) {
                throw new \Exception('The following vehicle does not exist in GTA 5 Online: '.$name.' ('.$vehicle->id.')');
            }

            return;
        }

        if (!$vehicle instanceof Vehicle) {
            $vehicle = new Vehicle();
            $vehicle->setName($name);
        }

        $howToUnlock = $this->gtaBaseReader->getFieldValue($xpath, 'how-to-unlock');
        $topSpeed = $this->gtaBaseReader->getFieldFloat($xpath, 'top-speed');
        $topSpeedMax = $this->gtaBaseReader->getFieldFloat($xpath, 'top-speed-broughy');

        $vehicle->setVehicleManufacturer($this->getVehicleManufacturer($xpath));
        $vehicle->setVehicleDrivetrain($this->getVehicleDrivetrain($xpath, $localesDb));
        $vehicle->setTitleUpdate($this->gtaBaseImporter->getTitleUpdate($this->gtaBaseReader->getFieldValue($xpath, 'update'), $name));
        $vehicle->setUrl($url);
        $vehicle->setRealLifeVehicle($this->gtaBaseReader->getFieldValue($xpath, 'based-on'));
        $vehicle->setPrice($this->gtaBaseReader->getFieldInt($xpath, 'price'));
        $vehicle->setDiscountedPrice($this->gtaBaseReader->getFieldInt($xpath, 'trade-price'));
        $vehicle->setEvolution(null !== $howToUnlock && str_contains($howToUnlock, 'variant'));
        $vehicle->setTopSpeedMiles($topSpeed);
        $vehicle->setTopSpeedKilometers(null !== $topSpeed ? round($topSpeed * self::KILOMETERS_PER_MILE, 2) : null);
        $vehicle->setTopSpeedMilesMaximum($topSpeedMax);
        $vehicle->setTopSpeedKilometersMaximum(null !== $topSpeedMax ? round($topSpeedMax * self::KILOMETERS_PER_MILE, 2) : null);
        $vehicle->setSeats((int) $this->gtaBaseReader->getFieldInt($xpath, 'seats'));
        $vehicle->setWeight($this->gtaBaseReader->getFieldInt($xpath, 'weight'));
        $vehicle->setGears($this->gtaBaseReader->getFieldInt($xpath, 'gears'));
        $vehicle->setSpeed($this->gtaBaseReader->getFieldFloat($xpath, 'speed'));
        $vehicle->setAcceleration($this->gtaBaseReader->getFieldFloat($xpath, 'acceleration'));
        $vehicle->setBraking($this->gtaBaseReader->getFieldFloat($xpath, 'braking'));
        $vehicle->setHandling($this->gtaBaseReader->getFieldFloat($xpath, 'handling'));

        $this->entityManager->persist($vehicle);
        $this->entityManager->flush();

        $vehicle->setPath($this->gtaBaseImporter->saveImage($this->gtaBaseReader->getThumbnail($xpath), 'vehicle', $vehicle->id));

        foreach ($localesDb as $localeDb) {
            $comment = $this->gtaBaseImporter->translate($this->gtaBaseReader->getFieldValue($xpath, 'notes'), $localeDb);
            $unlockVehicle = $this->gtaBaseImporter->translate($howToUnlock, $localeDb);

            if ($comment || $unlockVehicle) {
                $vehicleLocale = $this->vehicleLocaleRepository->findOneBy(['vehicle' => $vehicle, 'locale' => $localeDb]);

                if (!$vehicleLocale instanceof VehicleLocale) {
                    $vehicleLocale = new VehicleLocale();
                    $vehicleLocale->setVehicle($vehicle);
                    $vehicleLocale->setLocale($localeDb);
                }

                $vehicleLocale->setComment($comment);
                $vehicleLocale->setUnlockVehicle($unlockVehicle);

                $this->entityManager->persist($vehicleLocale);
            }
        }

        $vehicleRepository = $this->vehicleVehicleRepository;

        $this->linkSynchronizer->sync(
            $vehicleRepository->findBy(['vehicleTwo' => $vehicle]), 'VehicleOne',
            $this->getVehicles($this->gtaBaseReader->getRelatedNames($xpath, 'converted-from')),
            fn (Vehicle $vehicleOne) => new VehicleVehicle()->setVehicleOne($vehicleOne)->setVehicleTwo($vehicle)
        );
        $this->linkSynchronizer->sync(
            $vehicleRepository->findBy(['vehicleOne' => $vehicle]), 'VehicleTwo',
            $this->getVehicles($this->gtaBaseReader->getRelatedNames($xpath, 'variant-conversion')),
            fn (Vehicle $vehicleTwo) => new VehicleVehicle()->setVehicleOne($vehicle)->setVehicleTwo($vehicleTwo)
        );
        $this->linkSynchronizer->sync(
            array_filter(
                $this->vehicleVehicleAcquisitionRepository->findBy(['vehicle' => $vehicle]),
                fn (VehicleVehicleAcquisition $vehicleVehicleAcquisition) => !$vehicleVehicleAcquisition->getVehicleAcquisition()->isPromotion()
            ), 'VehicleAcquisition',
            $this->getLocalizedList($xpath, 'purchase', 'Acquisition Method: ', $this->vehicleAcquisitionRepository, $localesDb),
            fn (VehicleAcquisition $vehicleAcquisition) => new VehicleVehicleAcquisition()->setVehicle($vehicle)->setVehicleAcquisition($vehicleAcquisition)
        );
        $this->linkSynchronizer->sync(
            $this->vehicleDeliveryMethodRepository->findBy(['vehicle' => $vehicle]), 'DeliveryMethod',
            $this->getLocalizedList($xpath, 'request-delivery', 'Delivery Method: ', $this->deliveryMethodRepository, $localesDb),
            fn (DeliveryMethod $deliveryMethod) => new VehicleDeliveryMethod()->setVehicle($vehicle)->setDeliveryMethod($deliveryMethod)
        );
        $this->linkSynchronizer->sync(
            $this->vehicleModificationLocationRepository->findBy(['vehicle' => $vehicle]), 'ModificationLocation',
            $this->getLocalizedList($xpath, 'modifications', 'Modifications: ', $this->modificationLocationRepository, $localesDb),
            fn (ModificationLocation $modificationLocation) => new VehicleModificationLocation()->setVehicle($vehicle)->setModificationLocation($modificationLocation)
        );
        $this->linkSynchronizer->sync(
            $this->vehicleStorageLocationRepository->findBy(['vehicle' => $vehicle]), 'StorageLocation',
            $this->getLocalizedList($xpath, 'storage', 'Storage Location: ', $this->storageLocationRepository, $localesDb),
            fn (StorageLocation $storageLocation) => new VehicleStorageLocation()->setVehicle($vehicle)->setStorageLocation($storageLocation)
        );
        $this->linkSynchronizer->sync(
            $this->vehicleVehicleClassRepository->findBy(['vehicle' => $vehicle]), 'VehicleClass',
            $this->getLocalizedList($xpath, 'vehicle-class', 'Vehicle Class: ', $this->vehicleClassRepository, $localesDb),
            fn (VehicleClass $vehicleClass) => new VehicleVehicleClass()->setVehicle($vehicle)->setVehicleClass($vehicleClass)
        );

        $this->entityManager->flush();
    }

    /**
     * @param AbstractRepository<covariant object> $repository
     * @param Locale[]                             $localesDb
     *
     * @return list<object>
     *
     * @throws DeepLException
     */
    private function getLocalizedList(\DOMXPath $xpath, string $field, string $prefix, AbstractRepository $repository, array $localesDb): array
    {
        return array_map(
            fn (string $name) => $this->gtaBaseImporter->getLocalized($repository, $name, $localesDb),
            $this->gtaBaseReader->getFieldLinkTitles($xpath, $field, $prefix)
        );
    }

    /**
     * @param Locale[] $localesDb
     *
     * @throws DeepLException
     */
    private function getVehicleDrivetrain(\DOMXPath $xpath, array $localesDb): ?VehicleDrivetrain
    {
        $shortName = $this->gtaBaseReader->getFieldValue($xpath, 'drivetrain');

        if (null === $shortName) {
            return null;
        }

        return $this->gtaBaseImporter->getLocalized(
            $this->vehicleDrivetrainRepository, $shortName, $localesDb, fn (VehicleDrivetrain $vehicleDrivetrain) => $vehicleDrivetrain->setShortName($shortName),
            'shortName'
        );
    }

    private function getVehicleManufacturer(\DOMXPath $xpath): ?VehicleManufacturer
    {
        $name = $this->gtaBaseReader->getFieldValue($xpath, 'manufacturer');

        return null !== $name ? $this->gtaBaseImporter->getNamed($this->vehicleManufacturerRepository, $name) : null;
    }

    /**
     * @param list<string> $names
     *
     * @return list<Vehicle>
     */
    private function getVehicles(array $names): array
    {
        $vehicles = [] !== $names ? $this->vehicleRepository->findBy(['name' => $names]) : [];

        usort($vehicles, fn (Vehicle $a, Vehicle $b) => array_search($a->getName(), $names) <=> array_search($b->getName(), $names));

        return $vehicles;
    }
}
