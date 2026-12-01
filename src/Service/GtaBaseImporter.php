<?php

namespace App\Service;

use App\Entity\Locale;
use App\Entity\TitleUpdate;
use App\Helper\ConfigurationHelper;
use DeepL\DeepLException;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

/**
 * Écritures communes aux imports gtabase.com. Les listes de référence sont retrouvées par leur nom anglais, ou créées
 */
readonly class GtaBaseImporter
{
    public function __construct(
        private ConfigurationHelper $configurationHelper, private EntityManagerInterface $entityManager, private ParameterBagInterface $parameterBag
    ) {
    }

    /**
     * Liste traduite (<Entité> + <Entité>Locale) : le nom anglais est repris tel quel, les autres langues passent par DeepL
     *
     * @param Locale[] $localesDb
     *
     * @throws DeepLException
     */
    public function getLocalized(string $entityClass, string $name, array $localesDb, ?callable $configure = null, ?string $field = null): object
    {
        $shortName = substr(strrchr($entityClass, '\\'), 1);

        if ($field !== null) {
            if ($entity = $this->entityManager->getRepository($entityClass)->findOneBy([$field => $name])) {
                return $entity;
            }
        } elseif ($entityLocale = $this->entityManager->getRepository($entityClass . 'Locale')->findOneBy(['name' => $name])) {
            return $entityLocale->{'get' . $shortName}();
        }

        $entity = new $entityClass();

        if ($configure !== null) {
            $configure($entity);
        }

        $this->entityManager->persist($entity);

        foreach ($localesDb as $localeDb) {
            $localeClass  = $entityClass . 'Locale';
            $entityLocale = new $localeClass();
            $entityLocale->{'set' . $shortName}($entity);
            $entityLocale->setLocale($localeDb);
            $entityLocale->setName($localeDb->getCode() === 'en' ? $name : trim($this->configurationHelper->translate($name, 'en', $localeDb->getCode())));

            $this->entityManager->persist($entityLocale);
        }

        $this->entityManager->flush();

        return $entity;
    }

    /**
     * Liste à nom unique, non traduite (fabricants, zones...)
     */
    public function getNamed(string $entityClass, string $name, ?callable $configure = null): object
    {
        if ($entity = $this->entityManager->getRepository($entityClass)->findOneBy(['name' => $name])) {
            return $entity;
        }

        $entity = new $entityClass();
        $entity->setName($name);

        if ($configure !== null) {
            $configure($entity);
        }

        $this->entityManager->persist($entity);
        $this->entityManager->flush();

        return $entity;
    }

    /**
     * Une mise à jour de titre ne peut pas être créée par l'import : sa date de sortie n'est pas sur la fiche
     *
     * @throws Exception
     */
    public function getTitleUpdate(?string $name, string $itemName): ?TitleUpdate
    {
        if ($name === null) {
            return null;
        }

        if (!$titleUpdate = $this->entityManager->getRepository(TitleUpdate::class)->findOneBy(['name' => $name])) {
            throw new Exception('Unable to find the title update "' . $name . '" for: ' . $itemName);
        }

        return $titleUpdate;
    }

    /**
     * Image de la fiche, téléchargée une seule fois dans public/uploads/<dossier>
     */
    public function saveImage(?string $url, string $directory, int $id): ?string
    {
        if (!$url) {
            return null;
        }

        $filename = $id . '.jpg';
        $fullPath = $this->parameterBag->get('kernel.project_dir') . '/public/uploads/' . $directory . '/' . $filename;

        if (file_exists($fullPath)) {
            return $filename;
        }

        if (($imageContent = @file_get_contents($url)) === false || file_put_contents($fullPath, $imageContent) === false) {
            return null;
        }

        return $filename;
    }

    /**
     * Range les liens dans l'ordre de la fiche, en gardant ceux qui existent déjà et en retirant les autres
     *
     * @param array $linksDb liens existants indexés par l'identifiant de l'élément lié
     */
    public function syncLinks(array $linksDb, array $targets, callable $create): void
    {
        $position = 1;

        foreach ($targets as $target) {
            $link = $linksDb[$target->id] ?? $create($target);
            unset($linksDb[$target->id]);

            $link->setPosition($position++);

            $this->entityManager->persist($link);
        }

        foreach ($linksDb as $linkToRemove) {
            $this->entityManager->remove($linkToRemove);
        }
    }

    /**
     * Texte anglais de la fiche dans la langue voulue (les notes gtabase.com commencent parfois par "*")
     *
     * @throws DeepLException
     */
    public function translate(?string $text, Locale $localeDb): ?string
    {
        if ($text === null) {
            return null;
        }

        $text = ltrim($text, '* ');

        return $localeDb->getCode() !== 'en' ? trim($this->configurationHelper->translate($text, 'en', $localeDb->getCode())) : $text;
    }
}
