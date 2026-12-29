<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Identity\Domain\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * app:user:set-password — resetarea parolei de către operator:
 *  - parola veche nu mai funcționează, cea nouă da;
 *  - --generate produce o parolă utilizabilă, afișată o singură dată;
 *  - refuză conturi inexistente, parole scurte, combinația argument + --generate
 *    și lipsa parolei fără terminal interactiv;
 *  - lasă urmă în audit, fără parolă.
 *
 * @group functional
 */
final class SetPasswordCommandTest extends ApiTestCase
{
    public function testExplicitPasswordReplacesTheOldOne(): void
    {
        $client = static::createClient();
        $email = 'setpw-'.uniqid().'@example.test';
        $this->createUser($email, 'VecheParola1');

        self::assertSame(Command::SUCCESS, $this->runCommand(['email' => strtoupper($email), 'password' => 'NouaParola1']));

        self::assertSame(401, $this->loginStatus($client, $email, 'VecheParola1'));
        self::assertSame(200, $this->loginStatus($client, $email, 'NouaParola1'));

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $rows = $em->getConnection()->fetchAllAssociative(
            'SELECT * FROM audit_logs WHERE action = ?',
            ['identity.password_reset'],
        );
        self::assertNotEmpty($rows, 'Resetarea trebuie să apară în audit.');
        self::assertStringNotContainsString('NouaParola1', (string) json_encode(array_map(
            static fn (array $r): array => array_map(static fn ($v) => is_string($v) && !mb_check_encoding($v, 'UTF-8') ? '' : $v, $r),
            $rows,
        )), 'Parola nu are ce căuta în audit.');
    }

    public function testGeneratedPasswordIsPrintedAndWorks(): void
    {
        $client = static::createClient();
        $email = 'setpw-gen-'.uniqid().'@example.test';
        $this->createUser($email, 'VecheParola1');

        $tester = $this->tester();
        self::assertSame(Command::SUCCESS, $tester->execute(['email' => $email, '--generate' => true]));
        self::assertSame(1, preg_match('/: ([A-Za-z0-9]{16})\b/', $tester->getDisplay(), $m));

        self::assertSame(200, $this->loginStatus($client, $email, $m[1]));
    }

    public function testRejectsInvalidInput(): void
    {
        static::createClient();
        $email = 'setpw-bad-'.uniqid().'@example.test';
        $this->createUser($email, 'VecheParola1');

        self::assertSame(Command::FAILURE, $this->runCommand(['email' => 'nimeni-'.uniqid().'@example.test', 'password' => 'NouaParola1']));
        self::assertSame(Command::FAILURE, $this->runCommand(['email' => $email, 'password' => 'scurt']));
        self::assertSame(Command::FAILURE, $this->runCommand(['email' => $email, 'password' => 'NouaParola1', '--generate' => true]));
        self::assertSame(Command::FAILURE, $this->runCommand(['email' => $email], interactive: false));

        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        self::assertTrue($hasher->isPasswordValid($this->findUser($email), 'VecheParola1'), 'O comandă respinsă nu schimbă parola.');
    }

    /** @param array<string, mixed> $input */
    private function runCommand(array $input, bool $interactive = true): int
    {
        return $this->tester()->execute($input, ['interactive' => $interactive]);
    }

    private function tester(): CommandTester
    {
        return new CommandTester((new Application(static::$kernel))->find('app:user:set-password'));
    }

    private function createUser(string $email, string $password): void
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $user = new User($email);
        $user->setPasswordHash($hasher->hashPassword($user, $password));
        $em->persist($user);
        $em->flush();
    }

    private function findUser(string $email): User
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->clear();
        $user = $em->getRepository(User::class)->findOneBy(['email' => $email]);
        self::assertInstanceOf(User::class, $user);

        return $user;
    }

    private function loginStatus(KernelBrowser $client, string $email, string $password): int
    {
        $client->request('POST', '/api/auth/login', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode([
            'email' => $email, 'password' => $password,
        ]));

        return $client->getResponse()->getStatusCode();
    }
}
