<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Identity\Domain\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/**
 * - o parolă schimbată sau un 2FA resetat închide sesiunile deschise anterior;
 * - limitele se aplică pe adresa REALĂ a vizitatorului, din spatele proxy-urilor.
 *
 * @group functional
 */
final class SessionSecurityTest extends ApiTestCase
{
    public function testPasswordChangeEndsExistingSessions(): void
    {
        [$client, $email] = $this->loggedIn();
        $this->change($email, static fn (User $u) => $u->setPasswordHash('$2y$04$altceva'));

        $client->request('GET', '/api/vehicles');
        self::assertResponseStatusCodeSame(401);
    }

    public function testTwoFactorResetEndsExistingSessions(): void
    {
        $client = static::createClient();
        $email = $this->register($client);
        $this->change($email, static function (User $u): void {
            $u->setPendingTotpSecret('SECRETSECRET');
            $u->enableTotp([]);
        });
        $this->login($client, $email);
        $client->request('GET', '/api/vehicles');
        self::assertResponseIsSuccessful();

        $this->change($email, static fn (User $u) => $u->disableTotp());
        $client->request('GET', '/api/vehicles');
        self::assertResponseStatusCodeSame(401);
    }

    public function testUnfinishedTwoFactorEnrolmentKeepsSessions(): void
    {
        [$client, $email] = $this->loggedIn();
        $this->change($email, static fn (User $u) => $u->setPendingTotpSecret('SECRETSECRET'));

        $client->request('GET', '/api/vehicles');
        self::assertResponseIsSuccessful();
    }

    public function testVisitorAddressComesFromTheTrustedProxyChain(): void
    {
        // Clientul direct este containerul Next.js (adresă privată).
        $client = static::createClient();
        $email = $this->register($client);
        $attacker = ['REMOTE_ADDR' => '172.18.0.7', 'HTTP_X_FORWARDED_FOR' => '203.0.113.'.random_int(1, 254)];
        $victim = ['REMOTE_ADDR' => '172.18.0.7', 'HTTP_X_FORWARDED_FOR' => '198.51.100.'.random_int(1, 254)];

        for ($i = 0; $i < 5; ++$i) {
            self::assertSame(401, $this->attempt($client, $email, 'gresit', $attacker)); // limita de test: 5/min
        }
        self::assertSame(401, $this->attempt($client, $email, 'Parola1234', $attacker), 'A 6-a încercare e blocată chiar și cu parola corectă.');
        self::assertSame(200, $this->attempt($client, $email, 'Parola1234', $victim), 'Atacatorul nu blochează alt vizitator.');

        // Un antet trimis de pe o adresă publică (fără proxy) nu este crezut.
        $direct = '192.0.2.'.random_int(1, 254);
        $other = $this->register($client);
        for ($i = 0; $i < 5; ++$i) {
            $this->attempt($client, $other, 'gresit', ['REMOTE_ADDR' => $direct, 'HTTP_X_FORWARDED_FOR' => "10.9.8.$i"]);
        }
        self::assertSame(401, $this->attempt($client, $other, 'Parola1234', ['REMOTE_ADDR' => $direct, 'HTTP_X_FORWARDED_FOR' => '10.9.8.99']));
    }

    public function testSessionCookieIsSecureBehindTls(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/csrf', server: ['REMOTE_ADDR' => '172.18.0.7', 'HTTP_X_FORWARDED_PROTO' => 'https']);
        self::assertTrue($client->getRequest()->isSecure());
    }

    // --- helpers ---

    /** @param array<string, string> $server */
    private function attempt(KernelBrowser $client, string $email, string $password, array $server): int
    {
        $client->request('POST', '/api/auth/login', server: $server + ['CONTENT_TYPE' => 'application/json'], content: json_encode(['email' => $email, 'password' => $password]));

        return $client->getResponse()->getStatusCode();
    }

    /** @return array{0: KernelBrowser, 1: string} */
    private function loggedIn(): array
    {
        $client = static::createClient();
        $email = $this->register($client);
        $this->login($client, $email);
        $client->request('GET', '/api/vehicles');
        self::assertResponseIsSuccessful();

        return [$client, $email];
    }

    private function register(KernelBrowser $client): string
    {
        $email = 'ses-'.uniqid().'@example.test';
        $client->request('POST', '/api/auth/register', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode(['email' => $email, 'password' => 'Parola1234', 'consent' => true]));
        self::assertResponseStatusCodeSame(201);

        return $email;
    }

    private function login(KernelBrowser $client, string $email): void
    {
        self::assertSame(200, $this->attempt($client, $email, 'Parola1234', []));
    }

    private function change(string $email, callable $change): void
    {
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->clear();
        $user = $em->getRepository(User::class)->findOneBy(['email' => $email]);
        \assert($user instanceof User);
        $change($user);
        $em->flush();
        $em->clear();
    }
}
