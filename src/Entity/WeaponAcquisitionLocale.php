<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Traits\InfoUpdateTrait;
use App\Repository\WeaponAcquisitionLocaleRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[ORM\Entity(repositoryClass: WeaponAcquisitionLocaleRepository::class)]
#[ORM\Table(name: 'weapon_acquisition_locale')]
#[UniqueEntity(fields: ['locale', 'name'])]
class WeaponAcquisitionLocale
{
    use InfoUpdateTrait;
    #[ORM\Id]
    #[ORM\JoinColumn]
    #[ORM\ManyToOne(inversedBy: 'weaponAcquisitionLocales')]
    private WeaponAcquisition $weaponAcquisition;

    #[ORM\Id]
    #[ORM\JoinColumn]
    #[ORM\ManyToOne(inversedBy: 'weaponAcquisitionLocales')]
    private Locale $locale;

    #[ORM\Column(length: 256, nullable: false)]
    private string $name;

    public function getWeaponAcquisition(): ?WeaponAcquisition
    {
        return $this->weaponAcquisition;
    }

    public function setWeaponAcquisition(WeaponAcquisition $weaponAcquisition): static
    {
        $this->weaponAcquisition = $weaponAcquisition;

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
