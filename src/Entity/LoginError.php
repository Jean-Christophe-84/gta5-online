<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\LoginErrorRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: LoginErrorRepository::class)]
#[ORM\Table(name: 'login_error')]
class LoginError
{
    public const string PERMISSION_LOGIN_ERROR_VIEW = 'LOGIN_ERROR_VIEW';
    public const string PERMISSION_LOGIN_ERROR_ADD = 'LOGIN_ERROR_ADD';
    public const string PERMISSION_LOGIN_ERROR_EDIT = 'LOGIN_ERROR_EDIT';
    public const string PERMISSION_LOGIN_ERROR_DELETE = 'LOGIN_ERROR_DELETE';

    #[ORM\Column(nullable: false)]
    #[ORM\GeneratedValue]
    #[ORM\Id]
    private ?int $id = null {
        get {
            return $this->id;
        }
    }

    #[ORM\Column(length: 256, nullable: false)]
    private string $email;

    #[ORM\Column(nullable: false)]
    private \DateTime $date;

    #[ORM\Column(length: 256, nullable: false)]
    private string $ip;

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getDate(): \DateTime
    {
        return $this->date;
    }

    public function setDate(): static
    {
        $this->date = new \DateTime();

        return $this;
    }

    public function getIp(): string
    {
        return $this->ip;
    }

    public function setIp(string $ip): static
    {
        $this->ip = $ip;

        return $this;
    }
}
