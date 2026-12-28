<?php

namespace App\Entity;

use App\Entity\Traits\InfoUpdateTrait;
use App\Repository\WeaponUserRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: WeaponUserRepository::class)]
#[ORM\Table(name: 'weapon_user')]
class WeaponUser
{
    use InfoUpdateTrait;
    #[ORM\Id]
    #[ORM\JoinColumn]
    #[ORM\ManyToOne(inversedBy: 'weaponUsers')]
    private User $user;

    #[ORM\Id]
    #[ORM\JoinColumn]
    #[ORM\ManyToOne(inversedBy: 'weaponUsers')]
    private Weapon $weapon;

    #[ORM\Column(nullable: false, options: ['default' => false])]
    private bool $owned = false;

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getWeapon(): ?Weapon
    {
        return $this->weapon;
    }

    public function setWeapon(?Weapon $weapon): static
    {
        $this->weapon = $weapon;

        return $this;
    }

    public function isOwned(): ?bool
    {
        return $this->owned;
    }

    public function setOwned(bool $owned): static
    {
        $this->owned = $owned;

        return $this;
    }
}
