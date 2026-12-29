<?php

namespace App\Command;

use App\Entity\Locale;
use App\Entity\Property;
use App\Entity\PropertyAcquisition;
use App\Entity\PropertyArea;
use App\Entity\PropertyLocale;
use App\Entity\PropertyLocation;
use App\Entity\PropertyPropertyAcquisition;
use App\Entity\PropertyType;
use App\Enum\BackgroundJob;
use App\Helper\PropertyHelper;
use App\Repository\ConfigurationRepository;
use App\Repository\LocaleRepository;
use App\Repository\PropertyAcquisitionRepository;
use App\Repository\PropertyAreaRepository;
use App\Repository\PropertyLocaleRepository;
use App\Repository\PropertyLocationRepository;
use App\Repository\PropertyPropertyAcquisitionRepository;
use App\Repository\PropertyRepository;
use App\Repository\PropertyTypeRepository;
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
    name       : 'GetPropertiesCommand',
    description: 'Get properties from GTABase',
    aliases    : ['properties:get']
)]
class GetPropertiesCommand extends Command
{
    public function __construct(
        private readonly ConfigurationRepository $configurationRepository, private readonly EntityManagerInterface $entityManager,
        private readonly GtaBaseImporter $gtaBaseImporter, private readonly GtaBaseReader $gtaBaseReader,
        private readonly LinkSynchronizer $linkSynchronizer, private readonly LocaleRepository $localeRepository,
        private readonly PropertyAcquisitionRepository $propertyAcquisitionRepository,
        private readonly PropertyAreaRepository $propertyAreaRepository, private readonly PropertyHelper $propertyHelper,
        private readonly PropertyLocaleRepository $propertyLocaleRepository, private readonly PropertyLocationRepository $propertyLocationRepository,
        private readonly PropertyPropertyAcquisitionRepository $propertyPropertyAcquisitionRepository,
        private readonly PropertyRepository $propertyRepository, private readonly PropertyTypeRepository $propertyTypeRepository,
    ) {
        parent::__construct(AsCommand::class);
    }

    /**
     * @throws DoctrineDBALException|\Exception
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $configuration = $this->configurationRepository->get();
        $urls = $this->propertyHelper->getUrls();
        $localesDb = $this->localeRepository->findAll();
        $numberDatas = count($urls);
        $i = 1;

        $progressBar = new ProgressBar($output, $numberDatas);
        $progressBar->setFormat('debug');

        foreach ($urls as $url) {
            $this->processPropertyItem($url, $localesDb);

            if ($numberDatas > 0 && round(($i / $numberDatas) * 100) > 0) {
                $configuration->setPercentage(BackgroundJob::PROPERTIES, (int) round(($i / $numberDatas) * 100));
            }

            $this->configurationRepository->save($configuration);

            ++$i;

            $progressBar->advance();
        }

        $progressBar->finish();

        $configuration->setPercentage(BackgroundJob::PROPERTIES, 0);

        $this->configurationRepository->save($configuration);

        $output->writeln('');

        return Command::SUCCESS;
    }

    /**
     * @param Locale[] $localesDb
     *
     * @throws \Exception
     */
    private function processPropertyItem(string $url, array $localesDb): void
    {
        $xpath = $this->gtaBaseReader->load(file_get_contents($url));
        $name = $this->gtaBaseReader->getName($xpath);

        if (!($property = $this->propertyRepository->findOneBy(['name' => $name])) instanceof Property) {
            $property = new Property();
            $property->setName($name);
        }

        if (($propertyType = $this->getPropertyType($xpath, $localesDb)) instanceof PropertyType) {
            $property->setPropertyType($propertyType);
        }

        $property->setPropertyArea($propertyArea = $this->getPropertyArea($xpath));
        $property->setPropertyLocation($this->getPropertyLocation($xpath, $propertyArea));
        $property->setTitleUpdate($this->gtaBaseImporter->getTitleUpdate($this->gtaBaseReader->getFieldValue($xpath, 'update'), $name));
        $property->setUrl($url);

        if (($price = $this->gtaBaseReader->getFieldInt($xpath, 'price')) !== null) {
            $property->setPrice($price);
        } elseif (null === $property->id) {
            $property->setPrice(0);
        }

        $property->setDiscountedPrice($this->gtaBaseReader->getFieldInt($xpath, 'trade-price'));

        $this->entityManager->persist($property);
        $this->entityManager->flush();

        $property->setPath($this->gtaBaseImporter->saveImage($this->gtaBaseReader->getThumbnail($xpath), 'property', $property->id));

        foreach ($localesDb as $localeDb) {
            if ($comment = $this->gtaBaseImporter->translate($this->gtaBaseReader->getFieldValue($xpath, 'notes'), $localeDb)) {
                $propertyLocale = $this->propertyLocaleRepository->findOneBy(['property' => $property, 'locale' => $localeDb]);

                if (!$propertyLocale instanceof PropertyLocale) {
                    $propertyLocale = new PropertyLocale();
                    $propertyLocale->setProperty($property);
                    $propertyLocale->setLocale($localeDb);
                }

                $propertyLocale->setComment($comment);

                $this->entityManager->persist($propertyLocale);
            }
        }

        $propertyAcquisitionNames = $this->gtaBaseReader->getFieldLinkTitles($xpath, 'purchase', 'Acquisition Method: ');

        if ([] !== $propertyAcquisitionNames) {
            $this->linkSynchronizer->sync(
                array_filter(
                    $this->propertyPropertyAcquisitionRepository->findBy(['property' => $property]),
                    fn (PropertyPropertyAcquisition $propertyPropertyAcquisition) => !$propertyPropertyAcquisition->getPropertyAcquisition()->isPromotion()
                ), 'PropertyAcquisition',
                array_map(
                    fn (string $acquisitionName) => $this->gtaBaseImporter->getLocalized($this->propertyAcquisitionRepository, $acquisitionName, $localesDb),
                    $propertyAcquisitionNames
                ),
                fn (PropertyAcquisition $propertyAcquisition) => new PropertyPropertyAcquisition()->setProperty($property)->setPropertyAcquisition($propertyAcquisition)
            );
        }

        $this->entityManager->flush();
    }

    private function getPropertyArea(\DOMXPath $xpath): ?PropertyArea
    {
        $name = $this->gtaBaseReader->getFieldValue($xpath, 'area');

        return null !== $name ? $this->gtaBaseImporter->getNamed($this->propertyAreaRepository, $name) : null;
    }

    private function getPropertyLocation(\DOMXPath $xpath, ?PropertyArea $propertyArea): ?PropertyLocation
    {
        $name = $this->gtaBaseReader->getFieldValue($xpath, 'location');

        if (null === $name || !$propertyArea instanceof PropertyArea) {
            return null;
        }

        return $this->gtaBaseImporter->getNamed(
            $this->propertyLocationRepository, $name, fn (PropertyLocation $propertyLocation) => $propertyLocation->setPropertyArea($propertyArea)
        );
    }

    /**
     * @param Locale[] $localesDb
     *
     * @throws DeepLException
     */
    private function getPropertyType(\DOMXPath $xpath, array $localesDb): ?PropertyType
    {
        $name = $this->gtaBaseReader->getFieldValue($xpath, 'property');

        return null !== $name ? $this->gtaBaseImporter->getLocalized($this->propertyTypeRepository, $name, $localesDb) : null;
    }
}
