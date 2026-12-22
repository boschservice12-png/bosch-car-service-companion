<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Mesajele pe care backend-ul le trimite utilizatorului sunt în română, iar
 * aplicațiile le traduc din lib/server-messages.ts. Un mesaj nou fără traducere
 * ar apărea în română pe ecranul maghiar sau englez — testul îl semnalează.
 */
final class ServerMessageTranslationTest extends TestCase
{
    private const ROOT = __DIR__.'/../../..';

    public function testEveryUserFacingMessageIsTranslated(): void
    {
        $source = $this->read('apps/service-admin/lib/server-messages.ts');
        $known = [];
        preg_match_all("/^  \\[\\n    '((?:[^'\\\\\\\\]|\\\\\\\\.)*)',\\n/mu", $source, $m);
        foreach ($m[1] as $key) {
            $known[] = stripslashes($key);
        }
        self::assertGreaterThan(80, \count($known));

        $missing = [];
        foreach ($this->userFacingMessages() as $message => $file) {
            // Un mesaj terminat în „: " e completat prin concatenare.
            $found = str_ends_with($message, ': ')
                ? array_filter($known, static fn (string $k): bool => str_starts_with($k, $message)) !== []
                : \in_array($message, $known, true);
            if (!$found) {
                $missing[] = "$file: $message";
            }
        }
        self::assertSame([], $missing, 'Adăugați traducerea în lib/server-messages.ts (ambele aplicații).');
    }

    public function testBothAppsShareTheSameTranslations(): void
    {
        self::assertSame(
            $this->read('apps/service-admin/lib/server-messages.ts'),
            $this->read('apps/customer-web/lib/server-messages.ts'),
        );
    }

    /** @return array<string, string> mesaj => fișier */
    private function userFacingMessages(): array
    {
        $literal = "'(?:[^'\\\\\\\\]|\\\\\\\\.)*'";
        $statement = "/(?:ValidationFailedException::fromArray|InvalidArgumentException\\(|new ApiProblem\\(|new self\\('|->problem\\(|message: |errors\\[[^\\]]*\\]|'title' =>)(?:[^;'\\n]|\\n|$literal)*;?/u";

        $messages = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::ROOT.'/backend/src', \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            preg_match_all($statement, (string) file_get_contents($file->getPathname()), $statements);
            foreach ($statements[0] as $s) {
                preg_match_all("/$literal/u", $s, $literals);
                foreach ($literals[0] as $l) {
                    $text = stripslashes(substr($l, 1, -1));
                    // Propoziții, nu chei, tipuri sau antete HTTP.
                    if (preg_match('/^\p{Lu}[\p{L}-]* .*[\p{L}.):]\s?$|^\p{Lu}.*\.$/u', $text) === 1) {
                        $messages[$text] = $file->getFilename();
                    }
                }
            }
        }
        self::assertGreaterThan(80, \count($messages), 'Extragerea mesajelor nu mai funcționează.');

        return $messages;
    }

    private function read(string $path): string
    {
        $content = @file_get_contents(self::ROOT.'/'.$path);
        self::assertIsString($content, "$path lipsește.");

        return $content;
    }
}
