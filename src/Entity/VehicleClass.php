<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Traits\InfoUpdateTrait;
use App\Repository\VehicleClassRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: VehicleClassRepository::class)]
#[ORM\Table(name: 'vehicle_class')]
class VehicleClass
{
    use InfoUpdateTrait;
    public const string PERMISSION_VEHICLE_CLASS_VIEW = 'VEHICLE_CLASS_VIEW';
    public const string PERMISSION_VEHICLE_CLASS_ADD = 'VEHICLE_CLASS_ADD';
    public const string PERMISSION_VEHICLE_CLASS_EDIT = 'VEHICLE_CLASS_EDIT';
    public const string PERMISSION_VEHICLE_CLASS_DELETE = 'VEHICLE_CLASS_DELETE';

    #[ORM\Column(nullable: false)]
    #[ORM\GeneratedValue]
    #[ORM\Id]
    public ?int $id = null {
        get {
            return $this->id;
        }
    }

    #[ORM\Column(nullable: false, options: ['default' => false])]
    private bool $bicycle = false;

    /** @var Collection<int, VehicleClassLocale> */
    #[ORM\OneToMany(targetEntity: VehicleClassLocale::class, mappedBy: 'vehicleClass')]
    public Collection $vehicleClassLocales {
        get {
            return $this->vehicleClassLocales;
        }
    }

    /** @var Collection<int, VehicleVehicleClass> */
    #[ORM\OneToMany(targetEntity: VehicleVehicleClass::class, mappedBy: 'vehicleClass')]
    public Collection $vehicleVehicleClasses {
        get {
            return $this->vehicleVehicleClasses;
        }
    }

    public function __construct()
    {
        $this->vehicleClassLocales = new ArrayCollection();
        $this->vehicleVehicleClasses = new ArrayCollection();
    }

    public function isBicycle(): bool
    {
        return $this->bicycle;
    }

    public function setBicycle(bool $bicycle): static
    {
        $this->bicycle = $bicycle;

        return $this;
    }
}
