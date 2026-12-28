<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Traits\InfoUpdateTrait;
use App\Repository\VehicleAcquisitionLocaleRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[ORM\Entity(repositoryClass: VehicleAcquisitionLocaleRepository::class)]
#[ORM\Table(name: 'vehicle_acquisition_locale')]
#[UniqueEntity(fields: ['locale', 'name'])]
class VehicleAcquisitionLocale
{
    use InfoUpdateTrait;
    #[ORM\Id]
    #[ORM\JoinColumn]
    #[ORM\ManyToOne(inversedBy: 'vehicleAcquisitionLocales')]
    private VehicleAcquisition $vehicleAcquisition;

    #[ORM\Id]
    #[ORM\JoinColumn]
    #[ORM\ManyToOne(inversedBy: 'vehicleAcquisitionLocales')]
    private Locale $locale;

    #[ORM\Column(length: 256, nullable: false)]
    private string $name;

    public function getVehicleAcquisition(): ?VehicleAcquisition
    {
        return $this->vehicleAcquisition;
    }

    public function setVehicleAcquisition(VehicleAcquisition $vehicleAcquisition): static
    {
        $this->vehicleAcquisition = $vehicleAcquisition;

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
