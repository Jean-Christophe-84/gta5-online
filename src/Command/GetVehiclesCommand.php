<?php

namespace App\Command;

use App\Entity\Configuration;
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
use App\Helper\ConfigurationHelper;
use App\Helper\VehicleHelper;
use App\Service\GtaBaseImporter;
use App\Service\GtaBaseReader;
use DeepL\DeepLException;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\ORM\EntityManagerInterface;
use DOMXPath;
use Exception;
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
    const float KILOMETERS_PER_MILE = 1.609344;

    public function __construct(
        private readonly ConfigurationHelper $configurationHelper, private readonly EntityManagerInterface $entityManager,
        private readonly GtaBaseImporter     $gtaBaseImporter, private readonly GtaBaseReader $gtaBaseReader, private readonly VehicleHelper $vehicleHelper
    ) {
        parent::__construct(AsCommand::class);
    }

    /**
     * @throws DoctrineDBALException|Exception
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $configuration = $this->entityManager->getRepository(Configuration::class)->find(1);
        $urls          = $this->vehicleHelper->getUrls();
        $localesDb     = $this->entityManager->getRepository(Locale::class)->findAll();
        $numberDatas   = count($urls);
        $i             = 1;

        $progressBar = new ProgressBar($output, $numberDatas);
        $progressBar->setFormat('debug');

        foreach ($urls as $url) {
            $this->processVehicleItem($url, $localesDb);

            if ($numberDatas > 0 && round(($i / $numberDatas) * 100) > 0) {
                $configuration->setPercentageVehicles(round(($i / $numberDatas) * 100));
            }

            $this->entityManager->persist($configuration);
            $this->entityManager->flush();

            $i++;

            $progressBar->advance();
        }

        $progressBar->finish();

        $configuration->setPercentageVehicles(0);

        $this->entityManager->persist($configuration);
        $this->entityManager->flush();

        $output->writeln('');

        return Command::SUCCESS;
    }

    /**
     * @throws Exception
     */
    private function processVehicleItem(string $url, array $localesDb): void
    {
        $xpath   = $this->gtaBaseReader->load(file_get_contents($url));
        $name    = $this->gtaBaseReader->getName($xpath);
        $vehicle = $this->entityManager->getRepository(Vehicle::class)->findOneBy(['name' => $name]);

        if (!$this->gtaBaseReader->isGtaOnline($xpath)) {
            if ($vehicle) {
                throw new Exception('The following vehicle does not exist in GTA 5 Online: ' . $name . ' (' . $vehicle->id . ')');
            }

            return;
        }

        if (!$vehicle) {
            $vehicle = new Vehicle();
            $vehicle->setName($name);
        }

        $howToUnlock = $this->gtaBaseReader->getFieldValue($xpath, 'how-to-unlock');
        $topSpeed    = $this->gtaBaseReader->getFieldFloat($xpath, 'top-speed');
        $topSpeedMax = $this->gtaBaseReader->getFieldFloat($xpath, 'top-speed-broughy');

        $vehicle->setVehicleManufacturer($this->getVehicleManufacturer($xpath));
        $vehicle->setVehicleDrivetrain($this->getVehicleDrivetrain($xpath, $localesDb));
        $vehicle->setTitleUpdate($this->gtaBaseImporter->getTitleUpdate($this->gtaBaseReader->getFieldValue($xpath, 'update'), $name));
        $vehicle->setUrl($url);
        $vehicle->setRealLifeVehicle($this->gtaBaseReader->getFieldValue($xpath, 'based-on'));
        $vehicle->setPrice($this->gtaBaseReader->getFieldInt($xpath, 'price'));
        $vehicle->setDiscountedPrice($this->gtaBaseReader->getFieldInt($xpath, 'trade-price'));
        $vehicle->setEvolution($howToUnlock !== null && str_contains($howToUnlock, 'variant'));
        $vehicle->setTopSpeedMiles($topSpeed);
        $vehicle->setTopSpeedKilometers($topSpeed !== null ? round($topSpeed * self::KILOMETERS_PER_MILE, 2) : null);
        $vehicle->setTopSpeedMilesMaximum($topSpeedMax);
        $vehicle->setTopSpeedKilometersMaximum($topSpeedMax !== null ? round($topSpeedMax * self::KILOMETERS_PER_MILE, 2) : null);
        $vehicle->setSeats((int)$this->gtaBaseReader->getFieldInt($xpath, 'seats'));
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
            $comment       = $this->gtaBaseImporter->translate($this->gtaBaseReader->getFieldValue($xpath, 'notes'), $localeDb);
            $unlockVehicle = $this->gtaBaseImporter->translate($howToUnlock, $localeDb);

            if ($comment || $unlockVehicle) {
                $vehicleLocale = $this->entityManager->getRepository(VehicleLocale::class)->findOneBy(['vehicle' => $vehicle, 'locale' => $localeDb]);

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

        $vehicleRepository = $this->entityManager->getRepository(VehicleVehicle::class);

        $this->gtaBaseImporter->syncLinks(
            $this->configurationHelper->indexByEntityId($vehicleRepository->findBy(['vehicleTwo' => $vehicle]), 'VehicleOne'),
            $this->getVehicles($this->gtaBaseReader->getRelatedNames($xpath, 'converted-from')),
            fn(Vehicle $vehicleOne) => new VehicleVehicle()->setVehicleOne($vehicleOne)->setVehicleTwo($vehicle)
        );
        $this->gtaBaseImporter->syncLinks(
            $this->configurationHelper->indexByEntityId($vehicleRepository->findBy(['vehicleOne' => $vehicle]), 'VehicleTwo'),
            $this->getVehicles($this->gtaBaseReader->getRelatedNames($xpath, 'variant-conversion')),
            fn(Vehicle $vehicleTwo) => new VehicleVehicle()->setVehicleOne($vehicle)->setVehicleTwo($vehicleTwo)
        );
        // Les modes d'obtention de promotion sont saisis à la main : l'import ne les retire pas
        $this->gtaBaseImporter->syncLinks(
            array_filter(
                $this->configurationHelper->indexByEntityId(
                    $this->entityManager->getRepository(VehicleVehicleAcquisition::class)->findBy(['vehicle' => $vehicle]), 'VehicleAcquisition'
                ),
                fn(VehicleVehicleAcquisition $vehicleVehicleAcquisition) => !$vehicleVehicleAcquisition->getVehicleAcquisition()->isPromotion()
            ),
            $this->getLocalizedList($xpath, 'purchase', 'Acquisition Method: ', VehicleAcquisition::class, $localesDb),
            fn(VehicleAcquisition $vehicleAcquisition) => new VehicleVehicleAcquisition()->setVehicle($vehicle)->setVehicleAcquisition($vehicleAcquisition)
        );
        $this->gtaBaseImporter->syncLinks(
            $this->configurationHelper->indexByEntityId(
                $this->entityManager->getRepository(VehicleDeliveryMethod::class)->findBy(['vehicle' => $vehicle]), 'DeliveryMethod'
            ),
            $this->getLocalizedList($xpath, 'request-delivery', 'Delivery Method: ', DeliveryMethod::class, $localesDb),
            fn(DeliveryMethod $deliveryMethod) => new VehicleDeliveryMethod()->setVehicle($vehicle)->setDeliveryMethod($deliveryMethod)
        );
        $this->gtaBaseImporter->syncLinks(
            $this->configurationHelper->indexByEntityId(
                $this->entityManager->getRepository(VehicleModificationLocation::class)->findBy(['vehicle' => $vehicle]), 'ModificationLocation'
            ),
            $this->getLocalizedList($xpath, 'modifications', 'Modifications: ', ModificationLocation::class, $localesDb),
            fn(ModificationLocation $modificationLocation) => new VehicleModificationLocation()->setVehicle($vehicle)->setModificationLocation($modificationLocation)
        );
        $this->gtaBaseImporter->syncLinks(
            $this->configurationHelper->indexByEntityId(
                $this->entityManager->getRepository(VehicleStorageLocation::class)->findBy(['vehicle' => $vehicle]), 'StorageLocation'
            ),
            $this->getLocalizedList($xpath, 'storage', 'Storage Location: ', StorageLocation::class, $localesDb),
            fn(StorageLocation $storageLocation) => new VehicleStorageLocation()->setVehicle($vehicle)->setStorageLocation($storageLocation)
        );
        $this->gtaBaseImporter->syncLinks(
            $this->configurationHelper->indexByEntityId(
                $this->entityManager->getRepository(VehicleVehicleClass::class)->findBy(['vehicle' => $vehicle]), 'VehicleClass'
            ),
            $this->getLocalizedList($xpath, 'vehicle-class', 'Vehicle Class: ', VehicleClass::class, $localesDb),
            fn(VehicleClass $vehicleClass) => new VehicleVehicleClass()->setVehicle($vehicle)->setVehicleClass($vehicleClass)
        );

        $this->entityManager->flush();
    }

    /**
     * Éléments d'une liste traduite, dans l'ordre des liens de la fiche
     *
     * @throws DeepLException
     */
    private function getLocalizedList(DOMXPath $xpath, string $field, string $prefix, string $entityClass, array $localesDb): array
    {
        return array_map(
            fn(string $name) => $this->gtaBaseImporter->getLocalized($entityClass, $name, $localesDb),
            $this->gtaBaseReader->getFieldLinkTitles($xpath, $field, $prefix)
        );
    }

    /**
     * @throws DeepLException
     */
    private function getVehicleDrivetrain(DOMXPath $xpath, array $localesDb): ?VehicleDrivetrain
    {
        $shortName = $this->gtaBaseReader->getFieldValue($xpath, 'drivetrain');

        if ($shortName === null) {
            return null;
        }

        return $this->gtaBaseImporter->getLocalized(
            VehicleDrivetrain::class, $shortName, $localesDb, fn(VehicleDrivetrain $vehicleDrivetrain) => $vehicleDrivetrain->setShortName($shortName),
            'shortName'
        );
    }

    private function getVehicleManufacturer(DOMXPath $xpath): ?VehicleManufacturer
    {
        $name = $this->gtaBaseReader->getFieldValue($xpath, 'manufacturer');

        return $name !== null ? $this->gtaBaseImporter->getNamed(VehicleManufacturer::class, $name) : null;
    }

    /**
     * Véhicules liés déjà en base (un véhicule pas encore importé sera lié à son propre passage)
     */
    private function getVehicles(array $names): array
    {
        $vehicles = $names !== [] ? $this->entityManager->getRepository(Vehicle::class)->findBy(['name' => $names]) : [];

        usort($vehicles, fn(Vehicle $a, Vehicle $b) => array_search($a->getName(), $names) <=> array_search($b->getName(), $names));

        return $vehicles;
    }
}
