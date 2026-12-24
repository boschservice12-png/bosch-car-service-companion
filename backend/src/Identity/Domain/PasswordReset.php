<?php

declare(strict_types=1);

namespace App\Identity\Domain;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Cod de unică folosință pentru o parolă nouă. Îl emite un administrator după ce
 * a verificat identitatea persoanei; în bază rămâne doar un hash cu cheie.
 *
 * Încercările și consumarea se fac prin UPDATE condițional în
 * PasswordResetService (două cereri paralele nu pot trece amândouă).
 */
#[ORM\Entity]
#[ORM\Table(name: 'password_resets')]
class PasswordReset
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(length: 64)]
    private string $codeHash;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'created_by_id', nullable: true, onDelete: 'SET NULL')]
    private ?User $createdBy;

    #[ORM\Column(type: 'datetimetz_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetimetz_immutable')]
    private \DateTimeImmutable $expiresAt;

    /** Folosit, înlocuit de un cod mai nou sau epuizat. */
    #[ORM\Column(type: 'datetimetz_immutable', nullable: true)]
    private ?\DateTimeImmutable $closedAt = null;

    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    private int $attemptCount = 0;

    public function __construct(User $user, string $codeHash, User $createdBy, \DateTimeImmutable $expiresAt)
    {
        $this->id = Uuid::v7();
        $this->user = $user;
        $this->codeHash = $codeHash;
        $this->createdBy = $createdBy;
        $this->createdAt = new \DateTimeImmutable();
        $this->expiresAt = $expiresAt;
    }

    public function id(): Uuid
    {
        return $this->id;
    }

    public function codeHash(): string
    {
        return $this->codeHash;
    }

    public function expiresAt(): \DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function close(): void
    {
        $this->closedAt ??= new \DateTimeImmutable();
    }
}
