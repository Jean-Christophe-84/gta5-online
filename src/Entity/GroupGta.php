<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Traits\InfoUpdateTrait;
use App\Repository\GroupGtaRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: GroupGtaRepository::class)]
#[ORM\Table(name: 'group_gta')]
class GroupGta
{
    #[ORM\Column(nullable: false)]
    #[ORM\GeneratedValue]
    #[ORM\Id]
    public ?int $id = null {
        get {
            return $this->id;
        }
    }

    #[ORM\Column(name: '`default`', nullable: false, options: ['default' => false])]
    private bool $default = false;

    /** @var Collection<int, GroupGtaLocale> */
    #[ORM\OneToMany(targetEntity: GroupGtaLocale::class, mappedBy: 'groupGta')]
    public Collection $groupGtaLocales {
        get {
            return $this->groupGtaLocales;
        }
    }

    /** @var Collection<int, PermissionGroupGta> */
    #[ORM\OneToMany(targetEntity: PermissionGroupGta::class, mappedBy: 'groupGta')]
    public Collection $permissionGroups {
        get {
            return $this->permissionGroups;
        }
    }

    /** @var Collection<int, User> */
    #[ORM\OneToMany(targetEntity: User::class, mappedBy: 'groupGta')]
    public Collection $users {
        get {
            return $this->users;
        }
    }

    use InfoUpdateTrait;

    public function __construct()
    {
        $this->groupGtaLocales  = new ArrayCollection();
        $this->permissionGroups = new ArrayCollection();
        $this->users            = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDefault(): bool
    {
        return $this->default;
    }

    public function setDefault(bool $default): static
    {
        $this->default = $default;

        return $this;
    }

    /**
     * @return Collection<int, GroupGtaLocale>
     */
    public function getGroupGtaLocales(): Collection
    {
        return $this->groupGtaLocales;
    }

    /**
     * @return Collection<int, PermissionGroupGta>
     */
    public function getPermissionGroups(): Collection
    {
        return $this->permissionGroups;
    }

    /**
     * @return Collection<int, User>
     */
    public function getUsers(): Collection
    {
        return $this->users;
    }
}
