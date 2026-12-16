<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Traits\InfoUpdateTrait;
use App\Repository\VehicleAcquisitionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: VehicleAcquisitionRepository::class)]
#[ORM\Table(name: 'vehicle_acquisition')]
class VehicleAcquisition
{
    use InfoUpdateTrait;
    public const string PERMISSION_VEHICLE_ACQUISITION_VIEW = 'VEHICLE_ACQUISITION_VIEW';
    public const string PERMISSION_VEHICLE_ACQUISITION_ADD = 'VEHICLE_ACQUISITION_ADD';
    public const string PERMISSION_VEHICLE_ACQUISITION_EDIT = 'VEHICLE_ACQUISITION_EDIT';
    public const string PERMISSION_VEHICLE_ACQUISITION_DELETE = 'VEHICLE_ACQUISITION_DELETE';

    #[ORM\Column(nullable: false)]
    #[ORM\GeneratedValue]
    #[ORM\Id]
    public ?int $id = null {
        get {
            return $this->id;
        }
    }

    #[ORM\Column(nullable: false, options: ['default' => true])]
    private bool $acquirable = true;

    #[ORM\Column(nullable: false, options: ['default' => true])]
    private bool $available = true;

    #[ORM\Column(nullable: false, options: ['default' => false])]
    private bool $promotion = false;

    /** @var Collection<int, VehicleAcquisitionLocale> */
    #[ORM\OneToMany(targetEntity: VehicleAcquisitionLocale::class, mappedBy: 'vehicleAcquisition')]
    public Collection $vehicleAcquisitionLocales {
        get {
            return $this->vehicleAcquisitionLocales;
        }
    }

    /** @var Collection<int, VehicleVehicleAcquisition> */
    #[ORM\OneToMany(targetEntity: VehicleVehicleAcquisition::class, mappedBy: 'vehicleAcquisition')]
    public Collection $vehicleVehicleAcquisitions {
        get {
            return $this->vehicleVehicleAcquisitions;
        }
    }

    public function __construct()
    {
        $this->vehicleAcquisitionLocales = new ArrayCollection();
        $this->vehicleVehicleAcquisitions = new ArrayCollection();
    }

    public function isAcquirable(): bool
    {
        return $this->acquirable;
    }

    public function setAcquirable(bool $acquirable): static
    {
        $this->acquirable = $acquirable;

        return $this;
    }

    public function isAvailable(): bool
    {
        return $this->available;
    }

    public function setAvailable(bool $available): static
    {
        $this->available = $available;

        return $this;
    }

    public function isPromotion(): bool
    {
        return $this->promotion;
    }

    public function setPromotion(bool $promotion): static
    {
        $this->promotion = $promotion;

        return $this;
    }
}
