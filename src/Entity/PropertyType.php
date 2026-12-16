<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Traits\InfoUpdateTrait;
use App\Repository\PropertyTypeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PropertyTypeRepository::class)]
#[ORM\Table(name: 'property_type')]
class PropertyType
{
    use InfoUpdateTrait;
    public const string PERMISSION_PROPERTY_TYPE_VIEW = 'PROPERTY_TYPE_VIEW';
    public const string PERMISSION_PROPERTY_TYPE_ADD = 'PROPERTY_TYPE_ADD';
    public const string PERMISSION_PROPERTY_TYPE_EDIT = 'PROPERTY_TYPE_EDIT';
    public const string PERMISSION_PROPERTY_TYPE_DELETE = 'PROPERTY_TYPE_DELETE';

    #[ORM\Column(nullable: false)]
    #[ORM\GeneratedValue]
    #[ORM\Id]
    public ?int $id = null {
        get {
            return $this->id;
        }
    }

    /** @var Collection<int, Business> */
    #[ORM\OneToMany(targetEntity: Business::class, mappedBy: 'propertyType')]
    public Collection $businesses {
        get {
            return $this->businesses;
        }
    }

    /** @var Collection<int, Property> */
    #[ORM\OneToMany(targetEntity: Property::class, mappedBy: 'propertyType')]
    public Collection $properties {
        get {
            return $this->properties;
        }
    }

    /** @var Collection<int, PropertyTypeLocale> */
    #[ORM\OneToMany(targetEntity: PropertyTypeLocale::class, mappedBy: 'propertyType')]
    public Collection $propertyTypeLocales {
        get {
            return $this->propertyTypeLocales;
        }
    }

    /** @var Collection<int, PropertyTypeStorageLocation> */
    #[ORM\OneToMany(targetEntity: PropertyTypeStorageLocation::class, mappedBy: 'propertyType')]
    public Collection $propertyTypeStorageLocations {
        get {
            return $this->propertyTypeStorageLocations;
        }
    }

    public function __construct()
    {
        $this->businesses = new ArrayCollection();
        $this->properties = new ArrayCollection();
        $this->propertyTypeLocales = new ArrayCollection();
        $this->propertyTypeStorageLocations = new ArrayCollection();
    }
}
