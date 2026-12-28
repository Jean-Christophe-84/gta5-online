<?php

namespace App\Entity;

use App\Entity\Traits\InfoUpdateTrait;
use App\Repository\PropertyLocaleRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PropertyLocaleRepository::class)]
#[ORM\Table(name: 'property_locale')]
class PropertyLocale
{
    use InfoUpdateTrait;
    #[ORM\Id]
    #[ORM\JoinColumn]
    #[ORM\ManyToOne(inversedBy: 'propertyLocales')]
    private Property $property;

    #[ORM\Id]
    #[ORM\JoinColumn]
    #[ORM\ManyToOne(inversedBy: 'propertyLocales')]
    private Locale $locale;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $comment = null;

    public function getProperty(): ?Property
    {
        return $this->property;
    }

    public function setProperty(?Property $property): static
    {
        $this->property = $property;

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

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function setComment(?string $comment): static
    {
        $this->comment = $comment;

        return $this;
    }
}
