<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Traits\InfoUpdateTrait;
use App\Repository\ModificationLocationLocaleRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[ORM\Entity(repositoryClass: ModificationLocationLocaleRepository::class)]
#[ORM\Table(name: 'modification_location_locale')]
#[UniqueEntity(fields: ['locale', 'name'])]
class ModificationLocationLocale
{
    use InfoUpdateTrait;
    #[ORM\Id]
    #[ORM\JoinColumn]
    #[ORM\ManyToOne(inversedBy: 'modificationLocationLocales')]
    private ModificationLocation $modificationLocation;

    #[ORM\Id]
    #[ORM\JoinColumn]
    #[ORM\ManyToOne(inversedBy: 'modificationLocationLocales')]
    private Locale $locale;

    #[ORM\Column(length: 256, nullable: false)]
    private string $name;

    public function getModificationLocation(): ?ModificationLocation
    {
        return $this->modificationLocation;
    }

    public function setModificationLocation(ModificationLocation $modificationLocation): static
    {
        $this->modificationLocation = $modificationLocation;

        return $this;
    }

    public function getLocale(): ?Locale
    {
        return $this->locale;
    }

    public function setLocale(Locale $locale): static
    {
        $this->locale = $locale;

        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }
}
