<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Locale;
use App\Helper\ConfigurationHelper;
use Doctrine\ORM\EntityManagerInterface;
use ReflectionClass;

readonly class EntityLocaleResolver
{
    public function __construct(private ConfigurationHelper $configurationHelper, private EntityManagerInterface $entityManager)
    {
    }

    /**
     * @template T of object
     * @param class-string<T> $localeClass
     * @return T
     */
    public function resolve(object $entity, string $localeClass): object
    {
        $property     = lcfirst(substr(new ReflectionClass($localeClass)->getShortName(), 0, -strlen('Locale')));
        $locale       = $this->entityManager->getRepository(Locale::class)->find($this->configurationHelper->getUser()->getLocale()->id);
        $entityLocale = $this->entityManager->getRepository($localeClass)->findOneBy([$property => $entity, 'locale' => $locale]);

        if (!$entityLocale instanceof $localeClass) {
            $entityLocale = new $localeClass();
            $entityLocale->{'set' . ucfirst($property)}($entity);
            $entityLocale->setLocale($locale);
        }

        return $entityLocale;
    }
}
