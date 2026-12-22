<?php

declare(strict_types=1);

namespace App\Vehicle\Presentation;

use App\Identity\Domain\User;
use App\Vehicle\Domain\Vehicle;
use App\Vehicle\Domain\VehicleRepository;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Autorizare la nivel de obiect (nu doar ascundere în UI): un client poate
 * accesa/edita doar vehiculele al căror proprietar activ este. Adminul are acces.
 * Datele introduse de service (istoric, documente, note la scadențe) cer în plus ca
 * proprietatea să fie CONFIRMATĂ (SERVICE_DATA) — VIN-ul nu e un secret.
 */
final class VehicleVoter extends Voter
{
    public const VIEW = 'VEHICLE_VIEW';
    public const EDIT = 'VEHICLE_EDIT';
    public const SERVICE_DATA = 'VEHICLE_SERVICE_DATA';

    public function __construct(private readonly VehicleRepository $vehicles)
    {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::EDIT, self::SERVICE_DATA], true) && $subject instanceof Vehicle;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        if ($user->isServiceAdmin()) {
            return true;
        }

        $profile = $user->customerProfile();
        if ($profile === null) {
            return false;
        }

        \assert($subject instanceof Vehicle);

        return $attribute === self::SERVICE_DATA
            ? $this->vehicles->isVerifiedOwner($subject, $profile)
            : $this->vehicles->isActiveOwner($subject, $profile);
    }
}
