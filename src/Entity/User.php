<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'users')]
#[ORM\UniqueConstraint(name: 'uniq_users_email', columns: ['email'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    public const string ROLE_USER = 'ROLE_USER';
    public const string ROLE_ORGANIZER = 'ROLE_ORGANIZER';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    private string $email;

    #[ORM\Column(length: 100)]
    private string $name;

    /** @var list<string> */
    #[ORM\Column(type: 'json')]
    private array $roles;

    /** The password hash, set right after construction through setPassword(). */
    #[ORM\Column]
    private string $password = '';

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    /**
     * @param list<string> $roles extra roles; ROLE_USER is always granted
     */
    public function __construct(string $email, string $name, \DateTimeImmutable $createdAt, array $roles = [])
    {
        $email = self::normalizeEmail($email);
        if ('' === $email) {
            throw new \InvalidArgumentException('Email cannot be empty.');
        }

        $this->email = $email;
        $this->name = trim($name);
        $this->createdAt = $createdAt;
        $this->roles = array_values(array_unique($roles));
    }

    /**
     * Emails are stored lowercased and trimmed, so lookups must normalise the same way.
     */
    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getUserIdentifier(): string
    {
        \assert('' !== $this->email); // guaranteed by the constructor

        return $this->email;
    }

    /** @return list<string> */
    public function getRoles(): array
    {
        return array_values(array_unique([...$this->roles, self::ROLE_USER]));
    }

    public function isOrganizer(): bool
    {
        return \in_array(self::ROLE_ORGANIZER, $this->roles, true);
    }

    public function grantOrganizer(): void
    {
        if (!$this->isOrganizer()) {
            $this->roles[] = self::ROLE_ORGANIZER;
        }
    }

    public function revokeOrganizer(): void
    {
        $this->roles = array_values(array_diff($this->roles, [self::ROLE_ORGANIZER]));
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $hashedPassword): void
    {
        $this->password = $hashedPassword;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    #[\Deprecated('Nothing to erase: the plain password is never stored on the entity.')]
    public function eraseCredentials(): void
    {
    }
}
