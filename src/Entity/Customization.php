<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Traits\InfoUpdateTrait;
use App\Repository\CustomizationRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CustomizationRepository::class)]
#[ORM\Table(name: 'customization')]
class Customization
{
    use InfoUpdateTrait;
    public const string PERMISSION_CUSTOMIZATION_VIEW = 'CUSTOMIZATION_VIEW';
    public const string PERMISSION_CUSTOMIZATION_ADD = 'CUSTOMIZATION_ADD';
    public const string PERMISSION_CUSTOMIZATION_EDIT = 'CUSTOMIZATION_EDIT';
    public const string PERMISSION_CUSTOMIZATION_DELETE = 'CUSTOMIZATION_DELETE';

    #[ORM\Column(nullable: false)]
    #[ORM\GeneratedValue]
    #[ORM\Id]
    public ?int $id = null {
        get {
            return $this->id;
        }
    }

    /** @var Collection<int, CustomizationLocale> */
    #[ORM\OneToMany(targetEntity: CustomizationLocale::class, mappedBy: 'customization')]
    public Collection $customizationLocales {
        get {
            return $this->customizationLocales;
        }
    }

    /** @var Collection<int, WeaponCustomization> */
    #[ORM\OneToMany(targetEntity: WeaponCustomization::class, mappedBy: 'customization')]
    public Collection $weaponCustomizations {
        get {
            return $this->weaponCustomizations;
        }
    }

    public function __construct()
    {
        $this->customizationLocales = new ArrayCollection();
        $this->weaponCustomizations = new ArrayCollection();
    }
}
