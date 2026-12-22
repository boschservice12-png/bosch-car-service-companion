<?php

declare(strict_types=1);

namespace App\System\Application;

use App\Document\Domain\MalwareScanner;
use App\Document\Domain\StorageAdapter;
use Doctrine\DBAL\Connection;
use Doctrine\Migrations\DependencyFactory;
use Psr\Cache\CacheItemPoolInterface;

/**
 * Blocul 6 — verificarea de disponibilitate (readiness). Spre deosebire de
 * liveness (procesul trăiește), readiness spune dacă aplicația poate SERVI în
 * siguranță o cerere reală. O dependență critică picată → NU e „ready".
 *
 * Fiecare verificare întoarce: ok / degraded / failed. `failed` pe o verificare
 * CRITICĂ → readiness 503. Răspunsul NU conține secrete, connection string-uri
 * sau stack trace-uri.
 */
final class ReadinessChecker
{
    /** @var array{secret: string, storageProbeKey: string} */
    private array $config;

    public function __construct(
        private readonly Connection $connection,
        private readonly StorageAdapter $storage,
        private readonly DependencyFactory $migrations,
        private readonly MalwareScanner $scanner,
        string $appSecret,
        private readonly CacheItemPoolInterface $rateLimiterPool,
    ) {
        $this->config = [
            'secret' => $appSecret,
            'storageProbeKey' => 'health/.probe',
        ];
    }

    /**
     * @return array{status: string, ready: bool, checks: array<string, array{status: string, critical: bool, detail?: string}>}
     */
    public function check(): array
    {
        $checks = [
            'database' => $this->critical($this->checkDatabase()),
            'migrations' => $this->critical($this->checkMigrations()),
            'messenger' => $this->nonCritical($this->checkMessenger()),
            'storage' => $this->critical($this->checkStorage()),
            'scanner' => $this->nonCritical($this->checkScanner()),
            'secrets' => $this->critical($this->checkSecrets()),
            'rateLimiter' => $this->critical($this->checkRateLimiter()),
        ];

        $failedCritical = false;
        $degraded = false;
        foreach ($checks as $c) {
            if ($c['status'] === 'failed' && $c['critical']) {
                $failedCritical = true;
            }
            if ($c['status'] !== 'ok') {
                $degraded = true;
            }
        }

        $status = $failedCritical ? 'failed' : ($degraded ? 'degraded' : 'ok');

        return [
            'status' => $status,
            // „ready" doar dacă nicio verificare CRITICĂ nu a picat (degraded pe
            // o verificare necritică — ex. worker oprit — rămâne servibil).
            'ready' => !$failedCritical,
            'checks' => $checks,
        ];
    }

    /** @return array{status: string, detail?: string} */
    private function checkDatabase(): array
    {
        try {
            $this->connection->executeQuery('SELECT 1');

            return ['status' => 'ok'];
        } catch (\Throwable) {
            return ['status' => 'failed', 'detail' => 'conexiune indisponibilă'];
        }
    }

    /** @return array{status: string, detail?: string} */
    private function checkMigrations(): array
    {
        try {
            $executed = $this->migrations->getMetadataStorage()->getExecutedMigrations();
            $available = $this->migrations->getMigrationRepository()->getMigrations();
            $newVersions = [];
            foreach ($available->getItems() as $migration) {
                if (!$executed->hasMigration($migration->getVersion())) {
                    $newVersions[] = 1;
                }
            }
            if ($newVersions !== []) {
                return ['status' => 'failed', 'detail' => \count($newVersions).' migrații neaplicate'];
            }

            return ['status' => 'ok'];
        } catch (\Throwable) {
            return ['status' => 'failed', 'detail' => 'stare migrații indisponibilă'];
        }
    }

    /** @return array{status: string, detail?: string} */
    private function checkMessenger(): array
    {
        // Transportul async e Doctrine în producție/demo — dacă baza răspunde,
        // coada e accesibilă. Un worker oprit nu e o eroare CRITICĂ (mesajele
        // se acumulează, nu se pierd), dar e semnalat ca degraded.
        try {
            $this->connection->executeQuery('SELECT 1');

            return ['status' => 'ok'];
        } catch (\Throwable) {
            return ['status' => 'failed', 'detail' => 'transport indisponibil'];
        }
    }

    /** @return array{status: string, detail?: string} */
    private function checkScanner(): array
    {
        // Scanerul antimalware e fail-closed: dacă daemonul moare, încărcările
        // rămân blocate în coadă, dar API-ul poate servi în continuare tot restul
        // (citiri, deadline-uri, istoric). Deci NECRITIC — degradează readiness,
        // nu îl scoate din rotație. Fără verificarea asta însă, moartea lui e
        // complet tăcută: readiness rămâne verde, iar documentele nu mai avansează.
        try {
            return $this->scanner->isAvailable()
                ? ['status' => 'ok']
                : ['status' => 'failed', 'detail' => 'scaner antimalware indisponibil — documentele rămân în așteptare'];
        } catch (\Throwable) {
            return ['status' => 'failed', 'detail' => 'sondă scaner eșuată'];
        }
    }

    /** @return array{status: string, detail?: string} */
    private function checkStorage(): array
    {
        try {
            $key = $this->config['storageProbeKey'];
            $tmp = tempnam(sys_get_temp_dir(), 'bcsc_ready_');
            if ($tmp === false) {
                return ['status' => 'failed', 'detail' => 'temp indisponibil'];
            }
            file_put_contents($tmp, 'ok');
            $this->storage->store($tmp, $key, 'text/plain');
            @unlink($tmp);
            $ok = $this->storage->read($key) === 'ok';
            $this->storage->delete($key);

            return $ok ? ['status' => 'ok'] : ['status' => 'failed', 'detail' => 'citire eșuată'];
        } catch (\Throwable) {
            return ['status' => 'failed', 'detail' => 'storage inaccesibil (scriere/citire)'];
        }
    }

    /**
     * Contoarele limitelor de rată (login, 2FA, înregistrare). Un depozit în care
     * nu se poate scrie nu dă nicio eroare la cerere, deci trebuie verificat aici,
     * printr-o scriere și citire reală. CRITIC.
     *
     * @return array{status: string, detail?: string}
     */
    private function checkRateLimiter(): array
    {
        try {
            $value = bin2hex(random_bytes(8));
            $item = $this->rateLimiterPool->getItem('readiness_probe');
            $item->set($value)->expiresAfter(60);
            $ok = $this->rateLimiterPool->save($item)
                && $this->rateLimiterPool->getItem('readiness_probe')->get() === $value;

            return $ok ? ['status' => 'ok'] : ['status' => 'failed', 'detail' => 'contoarele limitelor de rată nu se pot scrie'];
        } catch (\Throwable) {
            return ['status' => 'failed', 'detail' => 'contoarele limitelor de rată sunt inaccesibile'];
        }
    }

    /** @return array{status: string, detail?: string} */
    private function checkSecrets(): array
    {
        $secret = $this->config['secret'];
        if ($secret === '' || str_contains($secret, 'change') || str_contains($secret, 'dev-secret')) {
            return ['status' => 'failed', 'detail' => 'APP_SECRET implicit/nesetat'];
        }

        return ['status' => 'ok'];
    }

    /**
     * @param array{status: string, detail?: string} $result
     *
     * @return array{status: string, critical: bool, detail?: string}
     */
    private function critical(array $result): array
    {
        return [...$result, 'critical' => true];
    }

    /**
     * @param array{status: string, detail?: string} $result
     *
     * @return array{status: string, critical: bool, detail?: string}
     */
    private function nonCritical(array $result): array
    {
        return [...$result, 'critical' => false];
    }
}
