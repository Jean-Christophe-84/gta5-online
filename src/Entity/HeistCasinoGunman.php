<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'heist_casino_gunman')]
class HeistCasinoGunman
{
    #[ORM\Column(nullable: false)]
    #[ORM\GeneratedValue]
    #[ORM\Id]
    public ?int $id = null {
        get {
            return $this->id;
        }
    }

    #[ORM\Column(length: 256, nullable: false)]
    private string $name;

    #[ORM\Column(nullable: false)]
    private int $percent;

    /** @var Collection<int, HeistCasinoGunmanWeapon> */
    #[ORM\OneToMany(targetEntity: HeistCasinoGunmanWeapon::class, mappedBy: 'heistCasinoGunman')]
    public Collection $heistCasinoGunmanWeapons {
        get {
            return $this->heistCasinoGunmanWeapons;
        }
    }

    /** @var Collection<int, HeistCasino> */
    #[ORM\OneToMany(targetEntity: HeistCasino::class, mappedBy: 'gunman')]
    public Collection $heistCasinos {
        get {
            return $this->heistCasinos;
        }
    }

    public function __construct()
    {
        $this->heistCasinoGunmanWeapons = new ArrayCollection();
        $this->heistCasinos             = new ArrayCollection();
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

    public function getPercent(): ?int
    {
        return $this->percent;
    }

    public function setPercent(int $percent): static
    {
        $this->percent = $percent;

        return $this;
    }
}
