<?php

declare(strict_types=1);

namespace App\Tests\Unit\Document;

use App\Document\Infrastructure\ClamAvScanner;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

/**
 * Doar „OK" și „FOUND" sunt verdicte. Orice alt răspuns e o eroare de reîncercat,
 * nu o infecție — la infecție fișierul se șterge definitiv.
 */
final class ClamAvScannerTest extends TestCase
{
    public function testCleanAndInfectedVerdicts(): void
    {
        self::assertTrue($this->scan("stream: OK\0"));
        self::assertFalse($this->scan("stream: Win.Test.EICAR_HDB-1 FOUND\0"));
    }

    /** @return iterable<string, array{string}> */
    public static function noVerdict(): iterable
    {
        yield 'conexiune închisă fără răspuns' => [''];
        yield 'fișier peste limită' => ["INSTREAM size limit exceeded. ERROR\0"];
        yield 'eroare internă' => ["stream: Can't allocate memory ERROR\0"];
        yield 'răspuns trunchiat' => ['stream: '];
    }

    /** @dataProvider noVerdict */
    public function testMissingVerdictIsAnErrorNotAnInfection(string $reply): void
    {
        $this->expectException(\RuntimeException::class);
        $this->scan($reply);
    }

    /** Pornește un „clamd" fals, într-un proces separat, care dă exact răspunsul cerut. */
    private function scan(string $reply): bool
    {
        $code = '$s=stream_socket_server("tcp://127.0.0.1:0");echo stream_socket_get_name($s,false),"\n";'
            .'$c=stream_socket_accept($s,10);stream_get_contents($c,10);$n=unpack("N",stream_get_contents($c,4))[1];'
            .'while($n>0){stream_get_contents($c,$n);$n=unpack("N",stream_get_contents($c,4))[1];}'
            .'fwrite($c,base64_decode($argv[1]));fclose($c);';
        $process = proc_open([\PHP_BINARY, '-r', $code, '--', base64_encode($reply)], [1 => ['pipe', 'w']], $pipes);
        self::assertIsResource($process);
        $port = (int) substr((string) strrchr(trim((string) fgets($pipes[1])), ':'), 1);

        try {
            return (new ClamAvScanner('127.0.0.1', $port, new NullLogger(), 5))->isClean(__FILE__);
        } finally {
            fclose($pipes[1]);
            proc_close($process);
        }
    }
}
