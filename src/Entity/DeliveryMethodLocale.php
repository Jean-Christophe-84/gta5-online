<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Traits\InfoUpdateTrait;
use App\Repository\DeliveryMethodLocaleRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[ORM\Entity(repositoryClass: DeliveryMethodLocaleRepository::class)]
#[ORM\Table(name: 'delivery_method_locale')]
#[UniqueEntity(fields: ['locale', 'name'])]
class DeliveryMethodLocale
{
    use InfoUpdateTrait;
    #[ORM\Id]
    #[ORM\JoinColumn]
    #[ORM\ManyToOne(inversedBy: 'deliveryMethodLocales')]
    private DeliveryMethod $deliveryMethod;

    #[ORM\Id]
    #[ORM\JoinColumn]
    #[ORM\ManyToOne(inversedBy: 'deliveryMethodLocales')]
    private Locale $locale;

    #[ORM\Column(length: 256, nullable: false)]
    private string $name;

    public function getDeliveryMethod(): ?DeliveryMethod
    {
        return $this->deliveryMethod;
    }

    public function setDeliveryMethod(DeliveryMethod $deliveryMethod): static
    {
        $this->deliveryMethod = $deliveryMethod;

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
