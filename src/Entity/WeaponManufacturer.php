<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Traits\InfoUpdateTrait;
use App\Repository\WeaponManufacturerRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: WeaponManufacturerRepository::class)]
#[ORM\Table(name: 'weapon_manufacturer')]
class WeaponManufacturer
{
    use InfoUpdateTrait;
    public const string PERMISSION_WEAPON_MANUFACTURER_VIEW = 'WEAPON_MANUFACTURER_VIEW';
    public const string PERMISSION_WEAPON_MANUFACTURER_ADD = 'WEAPON_MANUFACTURER_ADD';
    public const string PERMISSION_WEAPON_MANUFACTURER_EDIT = 'WEAPON_MANUFACTURER_EDIT';
    public const string PERMISSION_WEAPON_MANUFACTURER_DELETE = 'WEAPON_MANUFACTURER_DELETE';

    #[ORM\Column(nullable: false)]
    #[ORM\GeneratedValue]
    #[ORM\Id]
    public ?int $id = null {
        get {
            return $this->id;
        }
    }

    #[ORM\Column(length: 256, unique: true, nullable: false)]
    private string $name;

    /** @var Collection<int, Weapon> */
    #[ORM\OneToMany(targetEntity: Weapon::class, mappedBy: 'weaponManufacturer')]
    public Collection $weapons {
        get {
            return $this->weapons;
        }
    }

    public function __construct()
    {
        $this->weapons = new ArrayCollection();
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
