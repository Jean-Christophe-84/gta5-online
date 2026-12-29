<?php

namespace App\Command;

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
use App\Enum\BackgroundJob;
use App\Helper\WeaponHelper;
use App\Repository\ConfigurationRepository;
use App\Repository\CustomizationRepository;
use App\Repository\LocaleRepository;
use App\Repository\WeaponAcquisitionRepository;
use App\Repository\WeaponClassRepository;
use App\Repository\WeaponCustomizationRepository;
use App\Repository\WeaponLocaleRepository;
use App\Repository\WeaponManufacturerRepository;
use App\Repository\WeaponWeaponAcquisitionRepository;
use App\Repository\WeaponWeaponClassRepository;
use App\Repository\WeaponWeaponRepository;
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
    name       : 'GetWeaponsCommand',
    description: 'Get weapons from GTABase',
    aliases    : ['weapons:get']
)]
class GetWeaponsCommand extends Command
{
    public const string CAN_BE_MODIFIED = 'Can be modified';

    public function __construct(
        private readonly ConfigurationRepository $configurationRepository, private readonly CustomizationRepository $customizationRepository,
        private readonly EntityManagerInterface $entityManager, private readonly GtaBaseImporter $gtaBaseImporter,
        private readonly GtaBaseReader $gtaBaseReader, private readonly LinkSynchronizer $linkSynchronizer,
        private readonly LocaleRepository $localeRepository, private readonly WeaponAcquisitionRepository $weaponAcquisitionRepository,
        private readonly WeaponClassRepository $weaponClassRepository, private readonly WeaponCustomizationRepository $weaponCustomizationRepository,
        private readonly WeaponHelper $weaponHelper, private readonly WeaponLocaleRepository $weaponLocaleRepository,
        private readonly WeaponManufacturerRepository $weaponManufacturerRepository,
        private readonly WeaponWeaponAcquisitionRepository $weaponWeaponAcquisitionRepository,
        private readonly WeaponWeaponClassRepository $weaponWeaponClassRepository, private readonly WeaponWeaponRepository $weaponWeaponRepository,
    ) {
        parent::__construct(AsCommand::class);
    }

    /**
     * @throws DoctrineDBALException|\Exception
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $configuration = $this->configurationRepository->get();
        $urls = $this->weaponHelper->getUrls();
        $localesDb = $this->localeRepository->findAll();
        $numberDatas = count($urls);
        $i = 1;

        $progressBar = new ProgressBar($output, $numberDatas);
        $progressBar->setFormat('debug');

        foreach ($urls as $url) {
            $this->processWeaponItem($url, $localesDb);

            if ($numberDatas > 0 && round(($i / $numberDatas) * 100) > 0) {
                $configuration->setPercentage(BackgroundJob::WEAPONS, (int) round(($i / $numberDatas) * 100));
            }

            $this->configurationRepository->save($configuration);

            ++$i;

            $progressBar->advance();
        }

        $progressBar->finish();

        $configuration->setPercentage(BackgroundJob::WEAPONS, 0);

        $this->configurationRepository->save($configuration);

        $output->writeln('');

        return Command::SUCCESS;
    }

    /**
     * @param Locale[] $localesDb
     *
     * @throws \Exception
     */
    private function processWeaponItem(string $url, array $localesDb): void
    {
        $xpath = $this->gtaBaseReader->load(file_get_contents($url));
        $name = $this->gtaBaseReader->getName($xpath);
        $weapon = $this->getWeapons([$name])[0] ?? null;

        if (!$this->gtaBaseReader->isGtaOnline($xpath)) {
            if ($weapon) {
                throw new \Exception('The following weapon does not exist in GTA 5 Online: '.$name.' ('.$weapon->id.')');
            }

            return;
        }

        $weapon ??= new Weapon();
        $howToUnlock = $this->gtaBaseReader->getFieldValue($xpath, 'how-to-unlock');

        $weapon->setWeaponManufacturer($this->getWeaponManufacturer($xpath));
        $weapon->setTitleUpdate($this->gtaBaseImporter->getTitleUpdate($this->gtaBaseReader->getFieldValue($xpath, 'update'), $name));
        $weapon->setUrl($url);
        $weapon->setRealLifeWeapon($this->gtaBaseReader->getFieldValue($xpath, 'based-on'));
        $weapon->setPrice($this->gtaBaseReader->getFieldInt($xpath, 'price'));
        $weapon->setDiscountedPrice($this->gtaBaseReader->getFieldInt($xpath, 'trade-price'));
        $weapon->setUnlockRank($this->gtaBaseReader->getFieldInt($xpath, 'rank'));
        $weapon->setEvolution(null !== $howToUnlock && str_contains($howToUnlock, 'variant'));
        $weapon->setDamage($this->gtaBaseReader->getFieldFloat($xpath, 'damage'));
        $weapon->setFireRate($this->gtaBaseReader->getFieldFloat($xpath, 'fire-rate'));
        $weapon->setAccuracy($this->gtaBaseReader->getFieldFloat($xpath, 'accuracy'));
        $weapon->setRangeWeapon($this->gtaBaseReader->getFieldFloat($xpath, 'range'));
        $weapon->setClipSize($this->gtaBaseReader->getFieldFloat($xpath, 'weapon-capacity'));

        $this->entityManager->persist($weapon);
        $this->entityManager->flush();

        $weapon->setPath($this->gtaBaseImporter->saveImage($this->gtaBaseReader->getThumbnail($xpath), 'weapon', $weapon->id));

        foreach ($localesDb as $localeDb) {
            $weaponLocale = $this->weaponLocaleRepository->findOneBy(['weapon' => $weapon, 'locale' => $localeDb]);

            if (!$weaponLocale instanceof WeaponLocale) {
                $weaponLocale = new WeaponLocale();
                $weaponLocale->setWeapon($weapon);
                $weaponLocale->setLocale($localeDb);
                $weaponLocale->setName($name);
            }

            $comment = $this->gtaBaseImporter->translate($this->gtaBaseReader->getFieldValue($xpath, 'notes'), $localeDb);
            $unlockWeapon = $this->gtaBaseImporter->translate($howToUnlock, $localeDb);

            if ($comment || $unlockWeapon) {
                $weaponLocale->setComment($comment);
                $weaponLocale->setUnlockWeapon($unlockWeapon);
            }

            $this->entityManager->persist($weaponLocale);
        }

        $weaponRepository = $this->weaponWeaponRepository;

        $this->linkSynchronizer->sync(
            $weaponRepository->findBy(['weaponTwo' => $weapon]), 'WeaponOne',
            $this->getWeapons($this->gtaBaseReader->getRelatedNames($xpath, 'converted-from')),
            fn (Weapon $weaponOne) => new WeaponWeapon()->setWeaponOne($weaponOne)->setWeaponTwo($weapon)
        );
        $this->linkSynchronizer->sync(
            $weaponRepository->findBy(['weaponOne' => $weapon]), 'WeaponTwo',
            $this->getWeapons($this->gtaBaseReader->getRelatedNames($xpath, 'variant-conversion')),
            fn (Weapon $weaponTwo) => new WeaponWeapon()->setWeaponOne($weapon)->setWeaponTwo($weaponTwo)
        );
        $this->linkSynchronizer->sync(
            $this->weaponCustomizationRepository->findBy(['weapon' => $weapon]), 'Customization',
            $this->getCustomizations($xpath, $localesDb),
            fn (Customization $customization) => new WeaponCustomization()->setWeapon($weapon)->setCustomization($customization)
        );
        $this->linkSynchronizer->sync(
            array_filter(
                $this->weaponWeaponAcquisitionRepository->findBy(['weapon' => $weapon]),
                fn (WeaponWeaponAcquisition $weaponWeaponAcquisition) => !$weaponWeaponAcquisition->getWeaponAcquisition()->isPromotion()
            ), 'WeaponAcquisition',
            array_map(
                fn (string $acquisitionName) => $this->gtaBaseImporter->getLocalized($this->weaponAcquisitionRepository, $acquisitionName, $localesDb),
                $this->gtaBaseReader->getFieldLinkTitles($xpath, 'purchase', 'Acquisition Method: ')
            ),
            fn (WeaponAcquisition $weaponAcquisition) => new WeaponWeaponAcquisition()->setWeapon($weapon)->setWeaponAcquisition($weaponAcquisition)
        );
        $this->linkSynchronizer->sync(
            $this->weaponWeaponClassRepository->findBy(['weapon' => $weapon]), 'WeaponClass',
            array_map(
                fn (string $className) => $this->gtaBaseImporter->getLocalized(
                    $this->weaponClassRepository, $className, $localesDb,
                    fn (WeaponClass $weaponClass) => $weaponClass->setPosition($this->weaponClassRepository->count() + 1)
                ),
                $this->gtaBaseReader->getFieldLinkTitles($xpath, 'weapon-class', 'Weapon Class: ')
            ),
            fn (WeaponClass $weaponClass) => new WeaponWeaponClass()->setWeapon($weapon)->setWeaponClass($weaponClass)
        );

        $this->entityManager->flush();
    }

    /**
     * @param Locale[] $localesDb
     *
     * @return list<Customization>
     *
     * @throws DeepLException
     */
    private function getCustomizations(\DOMXPath $xpath, array $localesDb): array
    {
        if (self::CAN_BE_MODIFIED !== $this->gtaBaseReader->getFieldValue($xpath, 'modifications')) {
            return [];
        }

        return [$this->gtaBaseImporter->getLocalized($this->customizationRepository, self::CAN_BE_MODIFIED, $localesDb)];
    }

    private function getWeaponManufacturer(\DOMXPath $xpath): ?WeaponManufacturer
    {
        $name = $this->gtaBaseReader->getFieldValue($xpath, 'manufacturer');

        return null !== $name ? $this->gtaBaseImporter->getNamed($this->weaponManufacturerRepository, $name) : null;
    }

    /**
     * @param list<string> $names
     *
     * @return list<Weapon>
     */
    private function getWeapons(array $names): array
    {
        $weapons = [];
        $localeEn = $this->localeRepository->findOneBy(['code' => 'en']);

        foreach ($names as $name) {
            $weaponLocale = $this->weaponLocaleRepository->findOneBy(['locale' => $localeEn, 'name' => $name]);

            if ($weaponLocale instanceof WeaponLocale) {
                $weapons[] = $weaponLocale->getWeapon();
            }
        }

        return $weapons;
    }
}
