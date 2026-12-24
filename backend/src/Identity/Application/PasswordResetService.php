<?php

declare(strict_types=1);

namespace App\Identity\Application;

use App\Audit\Application\AuditRecorder;
use App\Audit\Domain\AuditLog;
use App\Identity\Domain\PasswordReset;
use App\Identity\Domain\ServiceAdmin;
use App\Identity\Domain\User;
use App\Shared\Presentation\ValidationFailedException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Parolă uitată: un administrator emite un cod după ce a verificat persoana, iar
 * aceasta își alege singură parola nouă. Parola nouă închide toate sesiunile
 * vechi (User::isEqualTo) și NU înlocuiește verificarea în doi pași.
 */
final class PasswordResetService
{
    public const METHODS = ['callback', 'in_person'];

    private const TTL_MINUTES = 30;
    /** 8 cifre și 5 încercări pe cod: șansa de ghicire e 1 la 20 de milioane. */
    private const MAX_ATTEMPTS = 5;

    private const ISSUED = 'identity.password_reset_issued';
    private const USED = 'identity.password_reset_used';
    private const BLOCKED = 'identity.password_reset_blocked';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly AuditRecorder $audit,
        #[\SensitiveParameter]
        #[Autowire('%kernel.secret%')]
        private readonly string $secret,
    ) {
    }

    /**
     * Emite un cod (codurile anterioare ale persoanei nu mai sunt valabile).
     * Codul în clar se întoarce o singură dată.
     *
     * @return array{code: string, expiresAt: string, name: string, email: string}
     */
    public function issue(User $target, User $issuer, string $method): array
    {
        foreach ($this->em->getRepository(PasswordReset::class)->findBy(['user' => $target, 'closedAt' => null]) as $old) {
            $old->close();
        }

        $code = str_pad((string) random_int(0, 99_999_999), 8, '0', STR_PAD_LEFT);
        $reset = new PasswordReset(
            $target,
            $this->hash($target, $code),
            $issuer,
            new \DateTimeImmutable(sprintf('+%d minutes', self::TTL_MINUTES)),
        );
        $this->em->persist($reset);
        $this->em->flush();
        $this->audit->record(self::ISSUED, 'User', (string) $target->id(), null, ['method' => $method]);

        return [
            'code' => substr($code, 0, 4).' '.substr($code, 4),
            'expiresAt' => $reset->expiresAt()->format(\DateTimeInterface::ATOM),
            'name' => $this->displayName($target),
            'email' => $target->getEmail(),
        ];
    }

    /**
     * Setează parola nouă. Email necunoscut, cod greșit, expirat, folosit sau
     * epuizat → același mesaj, ca răspunsul să nu spună ce conturi au un cod activ.
     */
    public function complete(string $email, string $code, #[\SensitiveParameter] string $newPassword): void
    {
        $user = $this->em->getRepository(User::class)->findOneBy(['email' => mb_strtolower(trim($email))]);
        $reset = $user === null || !$user->isActive() ? null
            : $this->em->getRepository(PasswordReset::class)->findOneBy(['user' => $user, 'closedAt' => null], ['createdAt' => 'DESC']);
        if ($user === null || $reset === null || $reset->expiresAt() <= new \DateTimeImmutable()) {
            throw $this->invalidCode();
        }

        // Încercarea se numără atomic ÎNAINTE de comparare.
        $counted = $this->update(
            'attempt_count = attempt_count + 1 WHERE id = :id AND closed_at IS NULL AND attempt_count < :max',
            $reset,
            ['max' => self::MAX_ATTEMPTS],
        );
        if (!$counted) {
            throw $this->invalidCode();
        }
        if (!hash_equals($reset->codeHash(), $this->hash($user, (string) preg_replace('/\D/', '', $code)))) {
            if ($this->close($reset, 'attempt_count >= :max', ['max' => self::MAX_ATTEMPTS])) {
                $this->audit->record(self::BLOCKED, 'User', (string) $user->id());
            }
            throw $this->invalidCode();
        }

        $hash = $this->hasher->hashPassword($user, $newPassword);
        $this->em->wrapInTransaction(function () use ($reset, $user, $hash): void {
            if (!$this->close($reset)) {
                throw $this->invalidCode();
            }
            $user->setPasswordHash($hash);
            $this->em->flush();
            $this->audit->record(self::USED, 'User', (string) $user->id());
        });
    }

    /** @return list<array{id: string, name: string, email: string, self: bool}> */
    public function staff(User $viewer): array
    {
        $admins = $this->em->getRepository(User::class)->findBy(
            ['role' => User::ROLE_SERVICE_ADMIN, 'isActive' => true],
            ['email' => 'ASC'],
        );

        return array_map(fn (User $u): array => [
            'id' => (string) $u->id(),
            'name' => $this->displayName($u),
            'email' => $u->getEmail(),
            'self' => $u->id()->equals($viewer->id()),
        ], $admins);
    }

    /** @return list<array{at: string, event: string, actor: ?string, target: ?string, targetIsAdmin: bool, method: ?string}> */
    public function log(int $limit = 20): array
    {
        /** @var list<array{action: string, actorId: ?Uuid, entityId: ?Uuid, after: ?array<string, mixed>, createdAt: \DateTimeImmutable}> $rows */
        $rows = $this->em->createQueryBuilder()
            ->select('a.action, a.actorId, a.entityId, a.after, a.createdAt')
            ->from(AuditLog::class, 'a')
            ->where('a.action IN (:actions)')
            ->setParameter('actions', [self::ISSUED, self::USED, self::BLOCKED])
            ->orderBy('a.createdAt', 'DESC')
            ->addOrderBy('a.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getArrayResult();

        return array_map(function (array $r): array {
            $actor = $r['actorId'] !== null ? $this->em->find(User::class, $r['actorId']) : null;
            $target = $r['entityId'] !== null ? $this->em->find(User::class, $r['entityId']) : null;

            return [
                'at' => $r['createdAt']->format(\DateTimeInterface::ATOM),
                'event' => substr($r['action'], \strlen('identity.password_reset_')),
                'actor' => $actor !== null ? $this->displayName($actor) : null,
                'target' => $target !== null ? $this->displayName($target) : null,
                'targetIsAdmin' => $target?->isServiceAdmin() ?? false,
                'method' => $r['after']['method'] ?? null,
            ];
        }, $rows);
    }

    private function displayName(User $user): string
    {
        $name = $user->isServiceAdmin()
            ? $this->em->getRepository(ServiceAdmin::class)->findOneBy(['user' => $user])?->displayName()
            : $user->customerProfile()?->fullName();

        return $name !== null && trim($name) !== '' ? $name : $user->getEmail();
    }

    /** @param array<string, int> $params */
    private function close(PasswordReset $reset, string $condition = '1 = 1', array $params = []): bool
    {
        return $this->update("closed_at = :now WHERE id = :id AND closed_at IS NULL AND $condition", $reset, $params + ['now' => new \DateTimeImmutable()]);
    }

    /** @param array<string, mixed> $params */
    private function update(string $sql, PasswordReset $reset, array $params): bool
    {
        return $this->em->getConnection()->executeStatement(
            'UPDATE password_resets SET '.$sql,
            $params + ['id' => $reset->id()],
            ['id' => 'uuid', 'now' => 'datetimetz_immutable'],
        ) === 1;
    }

    /** Hash cu cheie, legat de persoană: 8 cifre s-ar reconstitui ușor dintr-un hash simplu. */
    private function hash(User $user, string $digits): string
    {
        return hash_hmac('sha256', 'password-reset|'.$user->id().'|'.$digits, $this->secret);
    }

    private function invalidCode(): ValidationFailedException
    {
        return ValidationFailedException::fromArray([
            'code' => ['Cod greșit sau expirat. După 5 încercări greșite trebuie cerut un cod nou.'],
        ]);
    }
}
