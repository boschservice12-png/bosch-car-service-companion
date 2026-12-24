<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Customer\Domain\CustomerProfile;
use App\Identity\Application\TotpService;
use App\Identity\Domain\User;
use App\Vehicle\Domain\Vehicle;
use App\Vehicle\Domain\VehicleRepository;
use App\Vehicle\Domain\Vin;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Parolă uitată: codul îl emite un administrator, parola o alege persoana.
 *
 * @group functional
 */
final class PasswordResetTest extends ApiTestCase
{
    private const OLD = 'ParolaVeche1';
    private const NEW = 'ParolaNoua99';
    private const BAD_CODE = 'Cod greșit sau expirat. După 5 încercări greșite trebuie cerut un cod nou.';

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
    }

    public function testCustomerGetsCodeAndSetsNewPasswordWhichEndsOldSessions(): void
    {
        [$email, $vehicleId] = $this->customer();
        $admin = $this->admin();

        // Sesiunea veche a clientului, păstrată deoparte.
        self::assertSame(200, $this->login($email, self::OLD));
        $oldSession = $this->client->getCookieJar()->all();

        $this->client->getCookieJar()->clear();
        $this->csrf();
        $this->loginAdmin($admin);
        $issued = $this->post("/api/admin/vehicles/$vehicleId/password-reset", ['method' => 'callback'], 201);
        self::assertMatchesRegularExpression('/^\d{4} \d{4}$/', $issued['code']);
        self::assertSame($email, $issued['email']);
        self::assertEqualsWithDelta(time() + 1800, strtotime($issued['expiresAt']), 5);
        $stored = $this->db()->fetchFirstColumn('SELECT code_hash FROM password_resets');
        self::assertNotContains(hash('sha256', str_replace(' ', '', $issued['code'])), $stored);

        // Parola prea scurtă nu consumă codul; apoi codul merge și fără spațiu.
        $short = $this->reset($email, $issued['code'], 'scurta', 422);
        self::assertArrayHasKey('password', $short['errors']);
        $this->reset(' '.strtoupper($email).' ', str_replace(' ', '', $issued['code']), self::NEW, 200);

        // O singură folosire.
        self::assertSame(self::BAD_CODE, $this->reset($email, $issued['code'], 'AltaParola1', 422)['errors']['code'][0]);

        $log = $this->get('/api/admin/password-resets');
        self::assertSame(['used', 'issued'], [$log[0]['event'], $log[1]['event']]);
        self::assertSame('callback', $log[1]['method']);
        self::assertSame($admin['email'], $log[1]['actor']);
        self::assertSame('Ana Pop', $log[1]['target']);
        self::assertStringNotContainsString(str_replace(' ', '', $issued['code']), json_encode($this->db()->fetchAllAssociative('SELECT after FROM audit_logs')) ?: '');

        $this->client->getCookieJar()->clear();
        foreach ($oldSession as $cookie) {
            $this->client->getCookieJar()->set($cookie);
        }
        $this->client->request('GET', '/api/vehicles');
        self::assertResponseStatusCodeSame(401);
        self::assertSame(401, $this->login($email, self::OLD));
        self::assertSame(200, $this->login($email, self::NEW));
    }

    public function testFiveWrongCodesBlockTheRightOne(): void
    {
        [$email, $vehicleId] = $this->customer();
        $this->loginAdmin($this->admin());
        $code = $this->post("/api/admin/vehicles/$vehicleId/password-reset", ['method' => 'in_person'], 201)['code'];
        $wrong = $code === '1111 1111' ? '2222 2222' : '1111 1111';

        for ($i = 0; $i < 5; ++$i) {
            $this->reset($email, $wrong, self::NEW, 422);
        }
        $this->reset($email, $code, self::NEW, 422);
        self::assertSame('blocked', $this->get('/api/admin/password-resets')[0]['event']);
        self::assertSame(200, $this->login($email, self::OLD));
    }

    public function testFifthAttemptMayStillBeTheRightOne(): void
    {
        [$email, $vehicleId] = $this->customer();
        $this->loginAdmin($this->admin());
        $code = $this->post("/api/admin/vehicles/$vehicleId/password-reset", ['method' => 'in_person'], 201)['code'];
        $wrong = $code === '1111 1111' ? '2222 2222' : '1111 1111';
        for ($i = 0; $i < 4; ++$i) {
            $this->reset($email, $wrong, self::NEW, 422);
        }
        $this->reset($email, $code, self::NEW, 200);
    }

    public function testExpiredReplacedAndForeignCodesFailWithTheSameMessage(): void
    {
        [$email, $vehicleId] = $this->customer();
        [$other] = $this->customer();
        $this->loginAdmin($this->admin());
        $url = "/api/admin/vehicles/$vehicleId/password-reset";
        $first = $this->post($url, ['method' => 'in_person'], 201)['code'];
        $second = $this->post($url, ['method' => 'in_person'], 201)['code'];

        $answers = [];
        if ($first !== $second) {
            $answers[] = $this->reset($email, $first, self::NEW, 422);
        }
        $answers[] = $this->reset($other, $second, self::NEW, 422);
        $answers[] = $this->reset('nimeni-'.uniqid().'@example.test', $second, self::NEW, 422);
        $this->db()->executeStatement('UPDATE password_resets SET expires_at = ?', [new \DateTimeImmutable('-1 minute')], ['datetimetz_immutable']);
        $this->em()->clear();
        $answers[] = $this->reset($email, $second, self::NEW, 422);
        foreach ($answers as $answer) {
            self::assertSame(['code' => [self::BAD_CODE]], $answer['errors']);
        }
        self::assertSame(200, $this->login($email, self::OLD));
    }

    public function testIssuingNeedsAnAdminAMethodAndARealAccount(): void
    {
        [$email, $vehicleId] = $this->customer(phone: null);
        [, $importedVehicle] = $this->customer(password: '');
        $url = "/api/admin/vehicles/$vehicleId/password-reset";

        self::assertSame(200, $this->login($email, self::OLD));
        $this->post($url, ['method' => 'in_person'], 403);
        $this->client->request('GET', '/api/admin/staff');
        self::assertResponseStatusCodeSame(403);
        $this->client->request('GET', '/api/admin/password-resets');
        self::assertResponseStatusCodeSame(403);

        $admin = $this->admin();
        $this->loginAdmin($admin);
        self::assertArrayHasKey('method', $this->post($url, [], 422)['errors']);
        self::assertArrayHasKey('method', $this->post($url, ['method' => 'callback'], 422)['errors'], 'Fără telefon nu există apel de verificare.');
        self::assertArrayHasKey('owner', $this->post("/api/admin/vehicles/$importedVehicle/password-reset", ['method' => 'in_person'], 422)['errors']);
        self::assertFalse($this->get("/api/admin/vehicles/$importedVehicle")['ownerCanResetPassword']);
        self::assertTrue($this->get("/api/admin/vehicles/$vehicleId")['ownerCanResetPassword']);
    }

    /** Altfel codul 2FA cerut emitentului s-ar ocoli printr-o mașină pe numele colegului. */
    public function testStaffAccountCannotBeResetThroughAVehicle(): void
    {
        [, $vehicleId] = $this->customer(role: User::ROLE_SERVICE_ADMIN);
        $this->loginAdmin($this->admin());
        $this->post("/api/admin/vehicles/$vehicleId/password-reset", ['method' => 'in_person'], 422);
    }

    public function testDeactivatedAccountCannotUseItsCode(): void
    {
        [$email, $vehicleId] = $this->customer();
        $this->loginAdmin($this->admin());
        $code = $this->post("/api/admin/vehicles/$vehicleId/password-reset", ['method' => 'in_person'], 201)['code'];
        $user = $this->em()->getRepository(User::class)->findOneBy(['email' => $email]);
        \assert($user instanceof User);
        $user->requestDeletion();
        $this->em()->flush();
        $this->reset($email, $code, self::NEW, 422);
    }

    public function testColleagueResetNeedsFreshOwnCodeAndKeepsTwoFactor(): void
    {
        $issuer = $this->admin(true);
        $colleague = $this->admin(true);
        $this->loginAdmin($issuer);

        $staff = $this->get('/api/admin/staff');
        $ids = array_column($staff, 'id', 'email');
        self::assertTrue(array_column($staff, 'self', 'email')[$issuer['email']]);
        $url = '/api/admin/staff/'.$ids[$colleague['email']].'/password-reset';
        $otp = fn (int $offset = 0): string => $this->totp()->codeAt($issuer['secret'], time() + $offset);

        self::assertArrayHasKey('otp', $this->post($url, ['method' => 'in_person'], 422)['errors']);
        self::assertArrayHasKey('otp', $this->post($url, ['method' => 'in_person', 'otp' => $otp()], 422)['errors'], 'Codul folosit la login nu merge a doua oară.');
        self::assertArrayHasKey('staff', $this->post('/api/admin/staff/'.$ids[$issuer['email']].'/password-reset', ['method' => 'in_person', 'otp' => $otp(30)], 422)['errors']);
        $code = $this->post($url, ['method' => 'in_person', 'otp' => $otp(30)], 201)['code'];

        $this->reset($colleague['email'], $code, self::NEW, 200);
        self::assertSame(200, $this->login($colleague['email'], self::NEW));
        self::assertTrue(json_decode((string) $this->client->getResponse()->getContent(), true)['requiresOtp']);
        $this->client->request('GET', '/api/admin/staff');
        self::assertResponseStatusCodeSame(403);
    }

    public function testColleagueResetNeedsTwoFactorOnTheIssuerAndAStaffTarget(): void
    {
        [$email] = $this->customer();
        $target = $this->admin();
        $this->loginAdmin($this->admin());
        $id = fn (string $mail): string => (string) $this->em()->getRepository(User::class)->findOneBy(['email' => $mail])?->id();
        $body = ['method' => 'in_person', 'otp' => '123456'];
        self::assertArrayHasKey('otp', $this->post('/api/admin/staff/'.$id($target['email']).'/password-reset', $body, 422)['errors']);
        $this->post('/api/admin/staff/'.$id($email).'/password-reset', $body, 404);
    }

    public function testAttemptsAreLimitedPerAddress(): void
    {
        $server = ['REMOTE_ADDR' => '203.0.113.'.random_int(1, 254), 'CONTENT_TYPE' => 'application/json'];
        $body = json_encode(['email' => 'x@example.test', 'code' => '1', 'password' => self::NEW]);
        for ($i = 0; $i < 30; ++$i) {
            $this->client->request('POST', '/api/auth/password-reset', server: $server, content: $body);
            self::assertResponseStatusCodeSame(422);
        }
        $this->client->request('POST', '/api/auth/password-reset', server: $server, content: $body);
        self::assertResponseStatusCodeSame(429);
    }

    // --- helpers ---

    /** @return array{0: string, 1: string} email, id vehicul */
    private function customer(?string $phone = '0722555014', string $password = self::OLD, string $role = User::ROLE_CLIENT): array
    {
        $user = $this->user($role, $password);
        $profile = new CustomerProfile($user, 'Ana', 'Pop');
        $profile->updateContact($phone, null);
        $this->em()->persist($profile);
        $vehicle = new Vehicle(new Vin('WVWZZZ1KZ'.strtoupper(str_pad(dechex(random_int(0, 0xFFFFFFF)), 8, '0', STR_PAD_LEFT))), 'MS'.random_int(10, 99).'PWR', 'VW', 'Golf', 2016);
        $this->em()->persist($vehicle);
        $this->em()->flush();
        static::getContainer()->get(VehicleRepository::class)->assignOwner($vehicle, $profile, verified: true);
        $this->em()->flush();

        return [$user->getEmail(), (string) $vehicle->id()];
    }

    /** @return array{email: string, secret: ?string} */
    private function admin(bool $twoFactor = false): array
    {
        $user = $this->user(User::ROLE_SERVICE_ADMIN, self::OLD);
        $secret = null;
        if ($twoFactor) {
            $secret = $this->totp()->generateSecret();
            $user->setPendingTotpSecret($secret);
            $user->enableTotp([]);
            $this->em()->flush();
        }

        return ['email' => $user->getEmail(), 'secret' => $secret];
    }

    private function user(string $role, string $password): User
    {
        $user = new User('pwr-'.uniqid('', true).'@example.test', $role);
        if ($password !== '') {
            $user->setPasswordHash(static::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($user, $password));
        }
        $this->em()->persist($user);
        $this->em()->flush();

        return $user;
    }

    /** @param array{email: string, secret: ?string} $admin */
    private function loginAdmin(array $admin): void
    {
        self::assertSame(200, $this->login($admin['email'], self::OLD));
        if ($admin['secret'] !== null) {
            $this->post('/api/auth/2fa/verify', ['code' => $this->totp()->codeAt($admin['secret'], time())], 200);
        }
    }

    private function login(string $email, string $password): int
    {
        $this->client->request('POST', '/api/auth/login', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode(['email' => $email, 'password' => $password]));

        return $this->client->getResponse()->getStatusCode();
    }

    /** @return array<string, mixed> */
    private function reset(string $email, string $code, string $password, int $expected): array
    {
        return $this->post('/api/auth/password-reset', ['email' => $email, 'code' => $code, 'password' => $password], $expected);
    }

    /**
     * @param array<string, string> $body
     *
     * @return array<string, mixed>
     */
    private function post(string $url, array $body, int $expected): array
    {
        $this->client->request('POST', $url, server: ['CONTENT_TYPE' => 'application/json'], content: (string) json_encode($body));
        self::assertResponseStatusCodeSame($expected);

        return json_decode((string) $this->client->getResponse()->getContent(), true);
    }

    /** @return array<mixed> */
    private function get(string $url): array
    {
        $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();

        return json_decode((string) $this->client->getResponse()->getContent(), true);
    }

    private function csrf(): void
    {
        $this->client->getCookieJar()->set(new \Symfony\Component\BrowserKit\Cookie(\App\Shared\Security\CsrfProtectionSubscriber::COOKIE, self::CSRF_TOKEN));
    }

    private function em(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }

    private function db(): \Doctrine\DBAL\Connection
    {
        return $this->em()->getConnection();
    }

    private function totp(): TotpService
    {
        return static::getContainer()->get(TotpService::class);
    }
}
