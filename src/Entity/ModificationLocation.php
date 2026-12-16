<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Traits\InfoUpdateTrait;
use App\Repository\ModificationLocationRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ModificationLocationRepository::class)]
#[ORM\Table(name: 'modification_location')]
class ModificationLocation
{
    use InfoUpdateTrait;
    public const string PERMISSION_MODIFICATION_LOCATION_VIEW = 'MODIFICATION_LOCATION_VIEW';
    public const string PERMISSION_MODIFICATION_LOCATION_ADD = 'MODIFICATION_LOCATION_ADD';
    public const string PERMISSION_MODIFICATION_LOCATION_EDIT = 'MODIFICATION_LOCATION_EDIT';
    public const string PERMISSION_MODIFICATION_LOCATION_DELETE = 'MODIFICATION_LOCATION_DELETE';

    #[ORM\Column(nullable: false)]
    #[ORM\GeneratedValue]
    #[ORM\Id]
    public ?int $id = null {
        get {
            return $this->id;
        }
    }

    /** @var Collection<int, ModificationLocationLocale> */
    #[ORM\OneToMany(targetEntity: ModificationLocationLocale::class, mappedBy: 'modificationLocation')]
    public Collection $modificationLocationLocales {
        get {
            return $this->modificationLocationLocales;
        }
    }

    /** @var Collection<int, VehicleModificationLocation> */
    #[ORM\OneToMany(targetEntity: VehicleModificationLocation::class, mappedBy: 'modificationLocation')]
    public Collection $vehicleModificationLocations {
        get {
            return $this->vehicleModificationLocations;
        }
    }

    public function __construct()
    {
        $this->modificationLocationLocales = new ArrayCollection();
        $this->vehicleModificationLocations = new ArrayCollection();
    }
}
