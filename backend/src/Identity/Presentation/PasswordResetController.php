<?php

declare(strict_types=1);

namespace App\Identity\Presentation;

use App\Audit\Application\AuditRecorder;
use App\Identity\Application\PasswordResetService;
use App\Identity\Application\TotpReplayGuard;
use App\Identity\Application\TotpService;
use App\Identity\Domain\User;
use App\Shared\Presentation\ValidationFailedException;
use App\Shared\Security\ApiRateLimiter;
use App\Vehicle\Domain\VehicleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

/** Parolă uitată — fluxul este descris în PasswordResetService. */
final class PasswordResetController extends AbstractController
{
    public function __construct(
        private readonly PasswordResetService $resets,
        private readonly EntityManagerInterface $em,
        private readonly ApiRateLimiter $rateLimiter,
    ) {
    }

    /** Public: persoana introduce codul primit și parola nouă. */
    #[Route('/api/auth/password-reset', name: 'api_password_reset', methods: ['POST'])]
    public function complete(Request $request): JsonResponse
    {
        $this->rateLimiter->checkPasswordReset($request);

        // Parola se verifică întâi: o parolă prea scurtă nu consumă o încercare.
        $password = $this->field($request, 'password');
        if (mb_strlen($password) < 8) {
            throw ValidationFailedException::fromArray(['password' => ['Parola trebuie să aibă minim 8 caractere.']]);
        }
        if (\strlen($password) > 4096) {
            throw ValidationFailedException::fromArray(['password' => ['Parola este prea lungă.']]);
        }

        $this->resets->complete($this->field($request, 'email'), $this->field($request, 'code'), $password);

        return $this->json(['changed' => true]);
    }

    /** (admin) Cod pentru proprietarul activ al vehiculului. */
    #[Route('/api/admin/vehicles/{id}/password-reset', name: 'api_admin_vehicle_password_reset', methods: ['POST'])]
    public function issueForOwner(string $id, Request $request, VehicleRepository $vehicles): JsonResponse
    {
        $vehicle = Uuid::isValid($id) ? $vehicles->get(Uuid::fromString($id)) : null;
        $owner = $vehicle !== null ? $vehicles->findActiveOwner($vehicle) : null;
        if ($owner === null) {
            throw $this->createNotFoundException('Vehicul fără proprietar.');
        }

        $method = $this->method($request);
        // Un cont de service trece DOAR prin ruta de mai jos (cere codul 2FA al emitentului).
        if (!$owner->user()->canResetPasswordAsCustomer()) {
            throw ValidationFailedException::fromArray(['owner' => ['Clientul nu are un cont activ cu parolă.']]);
        }
        if ($method === 'callback' && trim((string) $owner->phone()) === '') {
            throw ValidationFailedException::fromArray(['method' => ['Clientul nu are un număr de telefon în evidență. Verificați-l personal.']]);
        }

        return $this->json($this->resets->issue($owner->user(), $this->currentUser(), $method), 201);
    }

    /** (admin) Conturile de service. */
    #[Route('/api/admin/staff', name: 'api_admin_staff', methods: ['GET'])]
    public function staff(): JsonResponse
    {
        return $this->json($this->resets->staff($this->currentUser()));
    }

    /** (admin) Cod pentru un coleg: cere și codul 2FA al celui care îl emite. */
    #[Route('/api/admin/staff/{id}/password-reset', name: 'api_admin_staff_password_reset', methods: ['POST'])]
    public function issueForStaff(
        string $id,
        Request $request,
        TotpService $totp,
        TotpReplayGuard $replayGuard,
        AuditRecorder $audit,
    ): JsonResponse {
        $issuer = $this->currentUser();
        $target = Uuid::isValid($id) ? $this->em->find(User::class, Uuid::fromString($id)) : null;
        if ($target === null || !$target->isServiceAdmin() || !$target->isActive()) {
            throw $this->createNotFoundException('Cont inexistent.');
        }
        if ($target->id()->equals($issuer->id())) {
            throw ValidationFailedException::fromArray(['staff' => ['Nu vă puteți emite singur un cod. Cereți altui administrator.']]);
        }
        $method = $this->method($request);

        $secret = $issuer->totpSecret();
        if (!$issuer->totpEnabled() || $secret === null) {
            throw ValidationFailedException::fromArray(['otp' => ['Activați întâi verificarea în doi pași pe contul dumneavoastră.']]);
        }
        $this->rateLimiter->checkTwoFactor($request, $issuer, 'staff-reset');
        $step = $totp->matchStep($secret, (string) preg_replace('/\s/', '', $this->field($request, 'otp')));
        if ($step === null || !$replayGuard->consume($issuer, $step)) {
            if ($step !== null) {
                $audit->record('identity.2fa_replay_rejected', 'User', (string) $issuer->id());
            }
            throw ValidationFailedException::fromArray(['otp' => ['Cod greșit sau deja folosit. Așteptați următorul cod din aplicație.']]);
        }
        $this->rateLimiter->resetTwoFactor($request, $issuer, 'staff-reset');

        return $this->json($this->resets->issue($target, $issuer, $method), 201);
    }

    /** (admin) Ultimele coduri emise și parole schimbate. */
    #[Route('/api/admin/password-resets', name: 'api_admin_password_resets', methods: ['GET'])]
    public function log(): JsonResponse
    {
        return $this->json($this->resets->log());
    }

    private function method(Request $request): string
    {
        $method = $this->field($request, 'method');
        if (!\in_array($method, PasswordResetService::METHODS, true)) {
            throw ValidationFailedException::fromArray(['method' => ['Alegeți cum ați verificat identitatea.']]);
        }

        return $method;
    }

    private function field(Request $request, string $name): string
    {
        $payload = json_decode($request->getContent(), true);
        $value = \is_array($payload) ? ($payload[$name] ?? null) : null;

        return \is_string($value) ? $value : '';
    }

    private function currentUser(): User
    {
        $user = $this->getUser();
        \assert($user instanceof User);

        return $user;
    }
}
