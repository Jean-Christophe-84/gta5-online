<?php

namespace App\Entity;

use App\Entity\Traits\InfoUpdateTrait;
use App\Enum\BackgroundJob;
use App\Repository\ConfigurationRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ConfigurationRepository::class)]
#[ORM\Table(name: 'configuration')]
class Configuration
{
    #[ORM\Column(nullable: false)]
    #[ORM\GeneratedValue]
    #[ORM\Id]
    public ?int $id = null {
        get {
            return $this->id;
        }
    }

    #[ORM\Column(nullable: false, options: ['default' => 0])]
    private int $percentageVehicles = 0;

    #[ORM\Column(nullable: false, options: ['default' => 0])]
    private int $percentageProperties = 0;

    #[ORM\Column(nullable: false, options: ['default' => 0])]
    private int $percentageWeapons = 0;

    #[ORM\Column(nullable: false, options: ['default' => 0])]
    private int $percentagePromotions = 0;

    use InfoUpdateTrait;

    public function getPercentage(BackgroundJob $backgroundJob): int
    {
        return match ($backgroundJob) {
            BackgroundJob::PROPERTIES => $this->percentageProperties,
            BackgroundJob::PROMOTIONS => $this->percentagePromotions,
            BackgroundJob::VEHICLES   => $this->percentageVehicles,
            BackgroundJob::WEAPONS    => $this->percentageWeapons
        };
    }

    public function setPercentage(BackgroundJob $backgroundJob, int $percentage): static
    {
        match ($backgroundJob) {
            BackgroundJob::PROPERTIES => $this->percentageProperties = $percentage,
            BackgroundJob::PROMOTIONS => $this->percentagePromotions = $percentage,
            BackgroundJob::VEHICLES   => $this->percentageVehicles   = $percentage,
            BackgroundJob::WEAPONS    => $this->percentageWeapons    = $percentage
        };

        return $this;
    }

    public function getPercentageVehicles(): int
    {
        return $this->percentageVehicles;
    }

    public function getPercentageProperties(): int
    {
        return $this->percentageProperties;
    }

    public function getPercentageWeapons(): int
    {
        return $this->percentageWeapons;
    }

    public function getPercentagePromotions(): int
    {
        return $this->percentagePromotions;
    }
}
