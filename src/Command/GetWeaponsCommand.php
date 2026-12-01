<?php

namespace App\Command;

use App\Entity\Configuration;
use App\Entity\Customization;
use App\Entity\Locale;
use App\Entity\Weapon;
use App\Entity\WeaponAcquisition;
use App\Entity\WeaponClass;
use App\Entity\WeaponCustomization;
use App\Entity\WeaponLocale;
use App\Entity\WeaponManufacturer;
use App\Entity\WeaponWeapon;
use App\Entity\WeaponWeaponAcquisition;
use App\Entity\WeaponWeaponClass;
use App\Helper\ConfigurationHelper;
use App\Helper\WeaponHelper;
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
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name       : 'GetWeaponsCommand',
    description: 'Get weapons from GTABase',
    aliases    : ['weapons:get']
)]
class GetWeaponsCommand extends Command
{
    const string CAN_BE_MODIFIED = 'Can be modified';

    public function __construct(
        private readonly ConfigurationHelper $configurationHelper, private readonly EntityManagerInterface $entityManager,
        private readonly GtaBaseImporter     $gtaBaseImporter, private readonly GtaBaseReader $gtaBaseReader, private readonly WeaponHelper $weaponHelper
    ) {
        parent::__construct(AsCommand::class);
    }

    protected function configure(): void
    {
        $this
            ->addOption("offset", "o", InputOption::VALUE_OPTIONAL, "offset")
            ->addOption("limit", "l", InputOption::VALUE_OPTIONAL, "limit");
    }

    /**
     * @throws DoctrineDBALException|Exception
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $configuration = $this->entityManager->getRepository(Configuration::class)->find(1);
        $urls          = $this->weaponHelper->getUrls();
        $localesDb     = $this->entityManager->getRepository(Locale::class)->findAll();
        $numberDatas   = count($urls);
        $i             = 1;

        $progressBar = new ProgressBar($output, $numberDatas);
        $progressBar->setFormat('debug');

        foreach ($urls as $url) {
            $this->processWeaponItem($url, $localesDb);

            if ($numberDatas > 0 && round(($i / $numberDatas) * 100) > 0) {
                $configuration->setPercentageWeapons(round(($i / $numberDatas) * 100));
            }

            $this->entityManager->persist($configuration);
            $this->entityManager->flush();

            $i++;

            $progressBar->advance();
        }

        $progressBar->finish();

        $configuration->setPercentageWeapons(0);

        $this->entityManager->persist($configuration);
        $this->entityManager->flush();

        $output->writeln('');

        return Command::SUCCESS;
    }

    /**
     * @throws Exception
     */
    private function processWeaponItem(string $url, array $localesDb): void
    {
        $xpath  = $this->gtaBaseReader->load(file_get_contents($url));
        $name   = $this->gtaBaseReader->getName($xpath);
        $weapon = $this->getWeapons([$name])[0] ?? null;

        if (!$this->gtaBaseReader->isGtaOnline($xpath)) {
            if ($weapon) {
                throw new Exception('The following weapon does not exist in GTA 5 Online: ' . $name . ' (' . $weapon->id . ')');
            }

            return;
        }

        $weapon      ??= new Weapon();
        $howToUnlock = $this->gtaBaseReader->getFieldValue($xpath, 'how-to-unlock');

        $weapon->setWeaponManufacturer($this->getWeaponManufacturer($xpath));
        $weapon->setTitleUpdate($this->gtaBaseImporter->getTitleUpdate($this->gtaBaseReader->getFieldValue($xpath, 'update'), $name));
        $weapon->setUrl($url);
        $weapon->setRealLifeWeapon($this->gtaBaseReader->getFieldValue($xpath, 'based-on'));
        $weapon->setPrice($this->gtaBaseReader->getFieldInt($xpath, 'price'));
        $weapon->setDiscountedPrice($this->gtaBaseReader->getFieldInt($xpath, 'trade-price'));
        $weapon->setUnlockRank($this->gtaBaseReader->getFieldInt($xpath, 'rank'));
        $weapon->setEvolution($howToUnlock !== null && str_contains($howToUnlock, 'variant'));
        $weapon->setDamage($this->gtaBaseReader->getFieldFloat($xpath, 'damage'));
        $weapon->setFireRate($this->gtaBaseReader->getFieldFloat($xpath, 'fire-rate'));
        $weapon->setAccuracy($this->gtaBaseReader->getFieldFloat($xpath, 'accuracy'));
        $weapon->setRangeWeapon($this->gtaBaseReader->getFieldFloat($xpath, 'range'));
        $weapon->setClipSize($this->gtaBaseReader->getFieldFloat($xpath, 'weapon-capacity'));

        $this->entityManager->persist($weapon);
        $this->entityManager->flush();

        $weapon->setPath($this->gtaBaseImporter->saveImage($this->gtaBaseReader->getThumbnail($xpath), 'weapon', $weapon->id));

        foreach ($localesDb as $localeDb) {
            $weaponLocale = $this->entityManager->getRepository(WeaponLocale::class)->findOneBy(['weapon' => $weapon, 'locale' => $localeDb]);

            if (!$weaponLocale instanceof WeaponLocale) {
                $weaponLocale = new WeaponLocale();
                $weaponLocale->setWeapon($weapon);
                $weaponLocale->setLocale($localeDb);
                $weaponLocale->setName($name);
            }

            $comment      = $this->gtaBaseImporter->translate($this->gtaBaseReader->getFieldValue($xpath, 'notes'), $localeDb);
            $unlockWeapon = $this->gtaBaseImporter->translate($howToUnlock, $localeDb);

            if ($comment || $unlockWeapon) {
                $weaponLocale->setComment($comment);
                $weaponLocale->setUnlockWeapon($unlockWeapon);
            }

            $this->entityManager->persist($weaponLocale);
        }

        $weaponRepository = $this->entityManager->getRepository(WeaponWeapon::class);

        $this->gtaBaseImporter->syncLinks(
            $this->configurationHelper->indexByEntityId($weaponRepository->findBy(['weaponTwo' => $weapon]), 'WeaponOne'),
            $this->getWeapons($this->gtaBaseReader->getRelatedNames($xpath, 'converted-from')),
            fn(Weapon $weaponOne) => new WeaponWeapon()->setWeaponOne($weaponOne)->setWeaponTwo($weapon)
        );
        $this->gtaBaseImporter->syncLinks(
            $this->configurationHelper->indexByEntityId($weaponRepository->findBy(['weaponOne' => $weapon]), 'WeaponTwo'),
            $this->getWeapons($this->gtaBaseReader->getRelatedNames($xpath, 'variant-conversion')),
            fn(Weapon $weaponTwo) => new WeaponWeapon()->setWeaponOne($weapon)->setWeaponTwo($weaponTwo)
        );
        $this->gtaBaseImporter->syncLinks(
            $this->configurationHelper->indexByEntityId(
                $this->entityManager->getRepository(WeaponCustomization::class)->findBy(['weapon' => $weapon]), 'Customization'
            ),
            $this->getCustomizations($xpath, $localesDb),
            fn(Customization $customization) => new WeaponCustomization()->setWeapon($weapon)->setCustomization($customization)
        );
        // Les modes d'obtention de promotion sont saisis à la main : l'import ne les retire pas
        $this->gtaBaseImporter->syncLinks(
            array_filter(
                $this->configurationHelper->indexByEntityId(
                    $this->entityManager->getRepository(WeaponWeaponAcquisition::class)->findBy(['weapon' => $weapon]), 'WeaponAcquisition'
                ),
                fn(WeaponWeaponAcquisition $weaponWeaponAcquisition) => !$weaponWeaponAcquisition->getWeaponAcquisition()->isPromotion()
            ),
            array_map(
                fn(string $acquisitionName) => $this->gtaBaseImporter->getLocalized(WeaponAcquisition::class, $acquisitionName, $localesDb),
                $this->gtaBaseReader->getFieldLinkTitles($xpath, 'purchase', 'Acquisition Method: ')
            ),
            fn(WeaponAcquisition $weaponAcquisition) => new WeaponWeaponAcquisition()->setWeapon($weapon)->setWeaponAcquisition($weaponAcquisition)
        );
        $this->gtaBaseImporter->syncLinks(
            $this->configurationHelper->indexByEntityId(
                $this->entityManager->getRepository(WeaponWeaponClass::class)->findBy(['weapon' => $weapon]), 'WeaponClass'
            ),
            array_map(
                fn(string $className) => $this->gtaBaseImporter->getLocalized(
                    WeaponClass::class, $className, $localesDb,
                    fn(WeaponClass $weaponClass) => $weaponClass->setPosition($this->entityManager->getRepository(WeaponClass::class)->count() + 1)
                ),
                $this->gtaBaseReader->getFieldLinkTitles($xpath, 'weapon-class', 'Weapon Class: ')
            ),
            fn(WeaponClass $weaponClass) => new WeaponWeaponClass()->setWeapon($weapon)->setWeaponClass($weaponClass)
        );

        $this->entityManager->flush();
    }

    /**
     * @throws DeepLException
     */
    private function getCustomizations(DOMXPath $xpath, array $localesDb): array
    {
        if ($this->gtaBaseReader->getFieldValue($xpath, 'modifications') !== self::CAN_BE_MODIFIED) {
            return [];
        }

        return [$this->gtaBaseImporter->getLocalized(Customization::class, self::CAN_BE_MODIFIED, $localesDb)];
    }

    private function getWeaponManufacturer(DOMXPath $xpath): ?WeaponManufacturer
    {
        $name = $this->gtaBaseReader->getFieldValue($xpath, 'manufacturer');

        return $name !== null ? $this->gtaBaseImporter->getNamed(WeaponManufacturer::class, $name) : null;
    }

    /**
     * Armes déjà en base, retrouvées par leur nom anglais, dans l'ordre des noms donnés
     */
    private function getWeapons(array $names): array
    {
        $weapons  = [];
        $localeEn = $this->entityManager->getRepository(Locale::class)->findOneBy(['code' => 'en']);

        foreach ($names as $name) {
            $weaponLocale = $this->entityManager->getRepository(WeaponLocale::class)->findOneBy(['locale' => $localeEn, 'name' => $name]);

            if ($weaponLocale instanceof WeaponLocale) {
                $weapons[] = $weaponLocale->getWeapon();
            }
        }

        return $weapons;
    }
}
