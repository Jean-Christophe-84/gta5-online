<?php

namespace App\Command;

use App\Entity\Configuration;
use App\Entity\Locale;
use App\Entity\Property;
use App\Entity\PropertyAcquisition;
use App\Entity\PropertyArea;
use App\Entity\PropertyLocale;
use App\Entity\PropertyLocation;
use App\Entity\PropertyPropertyAcquisition;
use App\Entity\PropertyType;
use App\Helper\ConfigurationHelper;
use App\Helper\PropertyHelper;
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
    name       : 'GetPropertiesCommand',
    description: 'Get properties from GTABase',
    aliases    : ['properties:get']
)]
class GetPropertiesCommand extends Command
{
    public function __construct(
        private readonly ConfigurationHelper $configurationHelper, private readonly EntityManagerInterface $entityManager,
        private readonly GtaBaseImporter     $gtaBaseImporter, private readonly GtaBaseReader $gtaBaseReader, private readonly PropertyHelper $propertyHelper
    ) {
        parent::__construct(AsCommand::class);
    }

    /**
     * @throws DoctrineDBALException|Exception
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $configuration = $this->entityManager->getRepository(Configuration::class)->find(1);
        $urls          = $this->propertyHelper->getUrls();
        $localesDb     = $this->entityManager->getRepository(Locale::class)->findAll();
        $numberDatas   = count($urls);
        $i             = 1;

        $progressBar = new ProgressBar($output, $numberDatas);
        $progressBar->setFormat('debug');

        foreach ($urls as $url) {
            $this->processPropertyItem($url, $localesDb);

            if ($numberDatas > 0 && round(($i / $numberDatas) * 100) > 0) {
                $configuration->setPercentageProperties(round(($i / $numberDatas) * 100));
            }

            $this->entityManager->persist($configuration);
            $this->entityManager->flush();

            $i++;

            $progressBar->advance();
        }

        $progressBar->finish();

        $configuration->setPercentageProperties(0);

        $this->entityManager->persist($configuration);
        $this->entityManager->flush();

        $output->writeln('');

        return Command::SUCCESS;
    }

    /**
     * @throws Exception
     */
    private function processPropertyItem(string $url, array $localesDb): void
    {
        $xpath = $this->gtaBaseReader->load(file_get_contents($url));
        $name  = $this->gtaBaseReader->getName($xpath);

        if (!$property = $this->entityManager->getRepository(Property::class)->findOneBy(['name' => $name])) {
            $property = new Property();
            $property->setName($name);
        }

        // Les fiches de guide n'ont pas de type : celui saisi à la main est alors gardé
        if ($propertyType = $this->getPropertyType($xpath, $localesDb)) {
            $property->setPropertyType($propertyType);
        }

        $property->setPropertyArea($propertyArea = $this->getPropertyArea($xpath));
        $property->setPropertyLocation($this->getPropertyLocation($xpath, $propertyArea));
        $property->setTitleUpdate($this->gtaBaseImporter->getTitleUpdate($this->gtaBaseReader->getFieldValue($xpath, 'update'), $name));
        $property->setUrl($url);

        if (($price = $this->gtaBaseReader->getFieldInt($xpath, 'price')) !== null) {
            $property->setPrice($price);
        } elseif ($property->id === null) {
            $property->setPrice(0);
        }

        $property->setDiscountedPrice($this->gtaBaseReader->getFieldInt($xpath, 'trade-price'));

        $this->entityManager->persist($property);
        $this->entityManager->flush();

        $property->setPath($this->gtaBaseImporter->saveImage($this->gtaBaseReader->getThumbnail($xpath), 'property', $property->id));

        foreach ($localesDb as $localeDb) {
            if ($comment = $this->gtaBaseImporter->translate($this->gtaBaseReader->getFieldValue($xpath, 'notes'), $localeDb)) {
                $propertyLocale = $this->entityManager->getRepository(PropertyLocale::class)->findOneBy(['property' => $property, 'locale' => $localeDb]);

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

        // Une fiche sans mode d'obtention laisse ceux saisis à la main, et l'import ne retire jamais les modes de promotion
        if ($propertyAcquisitionNames !== []) {
            $this->gtaBaseImporter->syncLinks(
                array_filter(
                    $this->configurationHelper->indexByEntityId(
                        $this->entityManager->getRepository(PropertyPropertyAcquisition::class)->findBy(['property' => $property]), 'PropertyAcquisition'
                    ),
                    fn(PropertyPropertyAcquisition $propertyPropertyAcquisition) => !$propertyPropertyAcquisition->getPropertyAcquisition()->isPromotion()
                ),
                array_map(
                    fn(string $acquisitionName) => $this->gtaBaseImporter->getLocalized(PropertyAcquisition::class, $acquisitionName, $localesDb),
                    $propertyAcquisitionNames
                ),
                fn(PropertyAcquisition $propertyAcquisition) => new PropertyPropertyAcquisition()->setProperty($property)->setPropertyAcquisition($propertyAcquisition)
            );
        }

        $this->entityManager->flush();
    }

    private function getPropertyArea(DOMXPath $xpath): ?PropertyArea
    {
        $name = $this->gtaBaseReader->getFieldValue($xpath, 'area');

        return $name !== null ? $this->gtaBaseImporter->getNamed(PropertyArea::class, $name) : null;
    }

    private function getPropertyLocation(DOMXPath $xpath, ?PropertyArea $propertyArea): ?PropertyLocation
    {
        $name = $this->gtaBaseReader->getFieldValue($xpath, 'location');

        if ($name === null || $propertyArea === null) {
            return null;
        }

        return $this->gtaBaseImporter->getNamed(
            PropertyLocation::class, $name, fn(PropertyLocation $propertyLocation) => $propertyLocation->setPropertyArea($propertyArea)
        );
    }

    /**
     * @throws DeepLException
     */
    private function getPropertyType(DOMXPath $xpath, array $localesDb): ?PropertyType
    {
        $name = $this->gtaBaseReader->getFieldValue($xpath, 'property');

        return $name !== null ? $this->gtaBaseImporter->getLocalized(PropertyType::class, $name, $localesDb) : null;
    }
}
