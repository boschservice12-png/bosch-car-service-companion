<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Console;

use App\Audit\Application\AuditRecorder;
use App\Identity\Domain\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Resetarea parolei de către operator — până acum singura cale pentru o parolă
 * pierdută era un cont nou (app:user:create). Se înregistrează în audit (fără
 * parolă). 2FA nu este atins: pentru telefon pierdut există app:2fa:reset.
 *
 * Parola vine, în ordinea preferinței:
 *  --generate     → generată aleator, afișată o singură dată;
 *  interactiv     → cerută ascuns (nu ajunge în istoricul shell-ului);
 *  argument       → pentru scripturi; rămâne în istoric și în `ps`.
 */
#[AsCommand(
    name: 'app:user:set-password',
    description: 'Setează o parolă nouă pentru un cont existent — audit obligatoriu.',
)]
final class SetPasswordCommand extends Command
{
    private const MIN_LENGTH = 8;
    private const GENERATED_LENGTH = 16;
    // Fără caractere ușor de confundat (0/O, 1/l/I) — parola se dictează/copiază.
    private const ALPHABET = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly AuditRecorder $audit,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'Emailul contului')
            ->addArgument('password', InputArgument::OPTIONAL, 'Parola nouă (min. 8 caractere); omiteți pentru prompt ascuns')
            ->addOption('generate', 'g', InputOption::VALUE_NONE, 'Generează o parolă aleatoare și o afișează o singură dată');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = strtolower(trim((string) $input->getArgument('email')));
        $password = $input->getArgument('password');
        $generate = (bool) $input->getOption('generate');

        $user = $this->em->getRepository(User::class)->findOneBy(['email' => $email]);
        if (!$user instanceof User) {
            $io->error('Nu există un cont cu acest email.');

            return Command::FAILURE;
        }
        if ($user->isAnonymized()) {
            $io->error('Contul a fost anonimizat (GDPR) și nu mai poate fi folosit.');

            return Command::FAILURE;
        }

        if ($generate && $password !== null) {
            $io->error('Folosiți fie --generate, fie o parolă explicită — nu ambele.');

            return Command::FAILURE;
        }

        if ($generate) {
            $password = $this->generatePassword();
        } elseif ($password === null) {
            if (!$input->isInteractive()) {
                $io->error('Fără terminal interactiv: dați parola ca argument sau folosiți --generate.');

                return Command::FAILURE;
            }
            $password = (string) $io->askHidden('Parola nouă');
            if ($password !== (string) $io->askHidden('Repetați parola')) {
                $io->error('Parolele nu coincid.');

                return Command::FAILURE;
            }
        }

        $password = (string) $password;
        if (strlen($password) < self::MIN_LENGTH) {
            $io->error(sprintf('Parola trebuie să aibă minim %d caractere.', self::MIN_LENGTH));

            return Command::FAILURE;
        }

        $user->setPasswordHash($this->hasher->hashPassword($user, $password));
        $this->em->flush();
        $this->audit->record('identity.password_reset', 'User', (string) $user->id(), null, [
            'resetBy' => 'console',
            'generated' => $generate,
        ]);

        if (!$user->isActive()) {
            $io->warning('Contul este dezactivat — parola a fost schimbată, dar login-ul rămâne blocat până la reactivare.');
        }

        if ($generate) {
            $io->success(sprintf('Parolă nouă pentru %s: %s', $email, $password));
            $io->note('Afișată o singură dată — nu este stocată nicăieri. Transmiteți-o pe un canal sigur.');
        } else {
            $io->success(sprintf('Parola a fost schimbată pentru %s.', $email));
        }

        return Command::SUCCESS;
    }

    private function generatePassword(): string
    {
        $max = strlen(self::ALPHABET) - 1;
        $password = '';
        for ($i = 0; $i < self::GENERATED_LENGTH; ++$i) {
            $password .= self::ALPHABET[random_int(0, $max)];
        }

        return $password;
    }
}
