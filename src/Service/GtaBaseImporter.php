<?php

namespace App\Service;

use App\Entity\Locale;
use App\Entity\TitleUpdate;
use App\Helper\ConfigurationHelper;
use App\Repository\TitleUpdateRepository;
use DeepL\DeepLException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

readonly class GtaBaseImporter
{
    public function __construct(
        private ConfigurationHelper $configurationHelper, private EntityManagerInterface $entityManager, private ParameterBagInterface $parameterBag,
        private TitleUpdateRepository $titleUpdateRepository,
    ) {
    }

    /**
     * @param class-string $entityClass
     * @param Locale[]     $localesDb
     *
     * @throws DeepLException
     */
    public function getLocalized(string $entityClass, string $name, array $localesDb, ?callable $configure = null, ?string $field = null): object
    {
        $shortName = substr(strrchr($entityClass, '\\'), 1);

        if (null !== $field) {
            if ($entity = $this->entityManager->getRepository($entityClass)->findOneBy([$field => $name])) {
                return $entity;
            }
        } elseif ($entityLocale = $this->entityManager->getRepository($this->getLocaleClass($entityClass))->findOneBy(['name' => $name])) {
            return $entityLocale->{'get'.$shortName}();
        }

        $entity = new $entityClass();

        if (null !== $configure) {
            $configure($entity);
        }

        $this->entityManager->persist($entity);

        foreach ($localesDb as $localeDb) {
            $localeClass = $entityClass.'Locale';
            $entityLocale = new $localeClass();
            $entityLocale->{'set'.$shortName}($entity);
            $entityLocale->setLocale($localeDb);
            $entityLocale->setName('en' === $localeDb->getCode() ? $name : trim($this->configurationHelper->translate($name, 'en', $localeDb->getCode())));

            $this->entityManager->persist($entityLocale);
        }

        $this->entityManager->flush();

        return $entity;
    }

    /**
     * @param class-string $entityClass
     */
    public function getNamed(string $entityClass, string $name, ?callable $configure = null): object
    {
        if ($entity = $this->entityManager->getRepository($entityClass)->findOneBy(['name' => $name])) {
            return $entity;
        }

        $entity = new $entityClass();
        $entity->setName($name);

        if (null !== $configure) {
            $configure($entity);
        }

        $this->entityManager->persist($entity);
        $this->entityManager->flush();

        return $entity;
    }

    /**
     * @throws \Exception
     */
    public function getTitleUpdate(?string $name, string $itemName): ?TitleUpdate
    {
        if (null === $name) {
            return null;
        }

        if (!($titleUpdate = $this->titleUpdateRepository->findOneBy(['name' => $name])) instanceof TitleUpdate) {
            throw new \Exception('Unable to find the title update "'.$name.'" for: '.$itemName);
        }

        return $titleUpdate;
    }

    public function saveImage(?string $url, string $directory, int $id): ?string
    {
        if (!$url) {
            return null;
        }

        $filename = $id.'.jpg';
        $fullPath = $this->parameterBag->get('kernel.project_dir').'/public/uploads/'.$directory.'/'.$filename;

        if (file_exists($fullPath)) {
            return $filename;
        }

        if (($imageContent = @file_get_contents($url)) === false || false === file_put_contents($fullPath, $imageContent)) {
            return null;
        }

        return $filename;
    }

    /**
     * @throws DeepLException
     */
    public function translate(?string $text, Locale $localeDb): ?string
    {
        if (null === $text) {
            return null;
        }

        $text = trim(ltrim($text, '* '));

        if ('' === $text) {
            return null;
        }

        return 'en' !== $localeDb->getCode() ? trim($this->configurationHelper->translate($text, 'en', $localeDb->getCode())) : $text;
    }

    /**
     * @param class-string $entityClass
     *
     * @return class-string
     */
    private function getLocaleClass(string $entityClass): string
    {
        /** @var class-string $localeClass */
        $localeClass = $entityClass.'Locale';

        return $localeClass;
    }
}
