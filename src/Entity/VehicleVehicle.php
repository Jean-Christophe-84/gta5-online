<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Traits\InfoUpdateTrait;
use App\Repository\VehicleVehicleRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: VehicleVehicleRepository::class)]
#[ORM\Table(name: 'vehicle_vehicle')]
class VehicleVehicle
{
    use InfoUpdateTrait;
    #[ORM\Id]
    #[ORM\JoinColumn]
    #[ORM\ManyToOne(inversedBy: 'vehicleVehicleOnes')]
    private Vehicle $vehicleOne;

    #[ORM\Id]
    #[ORM\JoinColumn]
    #[ORM\ManyToOne(inversedBy: 'vehicleVehicleTwos')]
    private Vehicle $vehicleTwo;

    #[ORM\Column(nullable: false, options: ['default' => 1])]
    private int $position;

    public function getVehicleOne(): ?Vehicle
    {
        return $this->vehicleOne;
    }

    public function setVehicleOne(Vehicle $vehicleOne): static
    {
        $this->vehicleOne = $vehicleOne;

        return $this;
    }

    public function getVehicleTwo(): ?Vehicle
    {
        return $this->vehicleTwo;
    }

    public function setVehicleTwo(Vehicle $vehicleTwo): static
    {
        $this->vehicleTwo = $vehicleTwo;

        return $this;
    }

    public function getPosition(): ?int
    {
        return $this->position;
    }

    public function setPosition(int $position): static
    {
        $this->position = $position;

        return $this;
    }
}
