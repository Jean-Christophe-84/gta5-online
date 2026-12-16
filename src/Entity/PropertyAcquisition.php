<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Traits\InfoUpdateTrait;
use App\Repository\PropertyAcquisitionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PropertyAcquisitionRepository::class)]
#[ORM\Table(name: 'property_acquisition')]
class PropertyAcquisition
{
    use InfoUpdateTrait;
    public const string PERMISSION_PROPERTY_ACQUISITION_VIEW = 'PROPERTY_ACQUISITION_VIEW';
    public const string PERMISSION_PROPERTY_ACQUISITION_ADD = 'PROPERTY_ACQUISITION_ADD';
    public const string PERMISSION_PROPERTY_ACQUISITION_EDIT = 'PROPERTY_ACQUISITION_EDIT';
    public const string PERMISSION_PROPERTY_ACQUISITION_DELETE = 'PROPERTY_ACQUISITION_DELETE';

    #[ORM\Column(nullable: false)]
    #[ORM\GeneratedValue]
    #[ORM\Id]
    public ?int $id = null {
        get {
            return $this->id;
        }
    }

    #[ORM\Column(nullable: false, options: ['default' => false])]
    private bool $promotion = false;

    /** @var Collection<int, PropertyAcquisitionLocale> */
    #[ORM\OneToMany(targetEntity: PropertyAcquisitionLocale::class, mappedBy: 'propertyAcquisition')]
    public Collection $propertyAcquisitionLocales {
        get {
            return $this->propertyAcquisitionLocales;
        }
    }

    /** @var Collection<int, PropertyPropertyAcquisition> */
    #[ORM\OneToMany(targetEntity: PropertyPropertyAcquisition::class, mappedBy: 'propertyAcquisition')]
    public Collection $propertyPropertyAcquisitions {
        get {
            return $this->propertyPropertyAcquisitions;
        }
    }

    public function __construct()
    {
        $this->propertyAcquisitionLocales = new ArrayCollection();
        $this->propertyPropertyAcquisitions = new ArrayCollection();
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
