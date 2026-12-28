<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Traits\InfoUpdateTrait;
use App\Repository\PropertyTypeStorageLocationRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PropertyTypeStorageLocationRepository::class)]
#[ORM\Table(name: 'property_type_storage_location')]
class PropertyTypeStorageLocation
{
    use InfoUpdateTrait;
    #[ORM\Id]
    #[ORM\JoinColumn]
    #[ORM\ManyToOne(inversedBy: 'propertyTypeStorageLocations')]
    private PropertyType $propertyType;

    #[ORM\Id]
    #[ORM\JoinColumn]
    #[ORM\ManyToOne(inversedBy: 'propertyTypeStorageLocations')]
    private StorageLocation $storageLocation;

    public function getPropertyType(): ?PropertyType
    {
        return $this->propertyType;
    }

    public function setPropertyType(PropertyType $propertyType): static
    {
        $this->propertyType = $propertyType;

        return $this;
    }

    public function getStorageLocation(): ?StorageLocation
    {
        return $this->storageLocation;
    }

    public function setStorageLocation(StorageLocation $storageLocation): static
    {
        $this->storageLocation = $storageLocation;

        return $this;
    }
}
