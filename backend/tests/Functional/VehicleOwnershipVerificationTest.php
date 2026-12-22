<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Identity\Domain\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Nici VIN-ul, nici emailul nu dovedesc că o mașină e a ta:
 *  - cine adaugă singur un VIN nu vede datele service-ului fără cod de activare;
 *  - cine își face cont cu emailul altcuiva nu primește mașina lui la import.
 *
 * @group functional
 */
final class VehicleOwnershipVerificationTest extends ApiTestCase
{
    public function testSelfAddedVinShowsNoServiceDataUntilConfirmedByCode(): void
    {
        $client = static::createClient();
        $admin = $this->createAdmin();
        $owner = $this->register($client);
        $this->login($client, $owner);
        $vehicle = $this->post($client, '/api/vehicles', ['vin' => $this->vin(), 'plateNumber' => 'MS 10 VIN'], 201);
        self::assertFalse($vehicle['ownershipVerified']);
        $id = $vehicle['id'];
        $this->post($client, "/api/vehicles/$id/deadlines", ['type' => 'RCA', 'expiresAt' => '2031-01-01'], 201);

        // Service-ul înregistrează o lucrare și o scadență pe aceeași mașină.
        $this->login($client, $admin);
        $record = $this->post($client, "/api/admin/vehicles/$id/service-records", [
            'serviceDate' => '2026-01-10', 'odometerKm' => 1000, 'workType' => 'Revizie', 'workDescription' => 'Lucrare confidențială',
        ], 201)['id'];
        $this->post($client, "/api/admin/service-records/$record/publish", [], 200);
        $itp = $this->post($client, "/api/vehicles/$id/deadlines", ['type' => 'ITP', 'expiresAt' => '2030-01-01', 'note' => 'notă service'], 201)['id'];
        $client->request('GET', "/api/admin/vehicles/$id");
        self::assertFalse($this->body($client)['ownerVerified'], 'Service-ul vede că proprietatea nu e confirmată.');
        $code = $this->post($client, "/api/admin/vehicles/$id/activation-token", [], 201)['token'];

        // Neconfirmat: niciun drum nu duce la datele service-ului.
        $this->login($client, $owner);
        foreach (["/api/vehicles/$id/service-records", "/api/vehicles/$id/service-records/pdf", "/api/service-records/$record", "/api/service-records/$record/pdf"] as $url) {
            $client->request('GET', $url);
            self::assertResponseStatusCodeSame(403, $url);
        }
        $client->request('GET', "/api/vehicles/$id/deadlines");
        self::assertCount(2, $this->body($client), 'Datele scadențelor rămân vizibile.');
        self::assertSame([null, null], array_column($this->body($client), 'note'), 'Nota service-ului nu.');
        $client->request('PATCH', "/api/deadlines/$itp", server: $this->json(), content: '{"expiresAt":"2020-01-01"}');
        self::assertResponseStatusCodeSame(403, 'Scadența service-ului nu se poate modifica.');
        $client->request('GET', '/api/me/export');
        self::assertResponseIsSuccessful();
        self::assertStringNotContainsString('Lucrare confid', (string) $client->getResponse()->getContent());
        self::assertSame([null, null], array_column($this->body($client)['vehicles'][0]['deadlines'], 'note'));

        // Codul confirmă și un proprietar care și-a adăugat singur mașina.
        self::assertTrue($this->post($client, '/api/me/vehicles/activate', ['token' => $code], 200)['id'] === $id);
        $client->request('GET', "/api/vehicles/$id");
        self::assertTrue($this->body($client)['ownershipVerified']);
        $client->request('GET', "/api/vehicles/$id/service-records");
        self::assertResponseIsSuccessful();
        self::assertCount(1, $this->body($client));
        $client->request('GET', "/api/vehicles/$id/deadlines");
        self::assertContains('notă service', array_column($this->body($client), 'note'));
    }

    public function testImportDoesNotHandACarToWhoeverRegisteredTheEmail(): void
    {
        $client = static::createClient();
        $admin = $this->createAdmin();
        $squatter = $this->register($client); // cont cu emailul altcuiva, neverificat
        $vin = $this->vin();
        $csv = "Proprietar;Numar inmatriculare;VIN;Telefon;Email\nPopescu Ion;MS 20 IMP;$vin;0744555666;$squatter\n";

        $this->login($client, $admin);
        $report = $this->import($client, $csv);
        self::assertSame(1, $report['errorCount'], 'Rândul este semnalat, nu trecut sub tăcere.');
        self::assertSame(0, $report['ownershipsCreated']);
        self::assertSame(1, $report['vehiclesCreated'], 'Mașina se înregistrează, ca să i se poată emite un cod.');

        $client->request('GET', '/api/admin/vehicles');
        $row = array_values(array_filter($this->body($client), static fn (array $v): bool => $v['vin'] === $vin))[0];
        self::assertNull($row['ownerName']);
        $code = $this->post($client, "/api/admin/vehicles/{$row['id']}/activation-token", [], 201)['token'];

        $this->login($client, $squatter);
        $client->request('GET', '/api/vehicles');
        self::assertSame([], $this->body($client));
        $client->request('GET', '/api/me/export');
        self::assertNull($this->body($client)['account']['phone'], 'Telefonul din evidență nu ajunge la cont.');

        // Clientul adevărat, cu codul primit de la service: după aceea importul merge normal.
        $this->post($client, '/api/me/vehicles/activate', ['token' => $code], 200);
        $this->login($client, $admin);
        $second = $this->vin();
        $report = $this->import($client, $csv."Popescu Ion;MS 21 IMP;$second;0744555666;$squatter\n");
        self::assertSame(0, $report['errorCount']);
        $this->login($client, $squatter);
        $client->request('GET', '/api/vehicles');
        self::assertCount(2, $this->body($client));
        self::assertSame([true, true], array_column($this->body($client), 'ownershipVerified'));
    }

    public function testImportDoesNotFillContactOfAnUnconfirmedOwner(): void
    {
        $client = static::createClient();
        $admin = $this->createAdmin();
        $owner = $this->register($client);
        $vin = $this->vin();
        $this->login($client, $owner);
        $this->post($client, '/api/vehicles', ['vin' => $vin, 'plateNumber' => 'MS 30 IMP'], 201);

        $this->login($client, $admin);
        $this->import($client, "Proprietar;Numar inmatriculare;VIN;Telefon;Email\nPopescu Ion;MS 30 IMP;$vin;0744777888;$owner\n");

        $this->login($client, $owner);
        $client->request('GET', '/api/me/export');
        self::assertStringNotContainsString('0744777888', (string) $client->getResponse()->getContent());
        $client->request('GET', '/api/vehicles');
        self::assertFalse($this->body($client)[0]['ownershipVerified'], 'Importul nu confirmă proprietatea.');
    }

    // --- helpers ---

    /** @param array<string, mixed> $data @return array<string, mixed> */
    private function post(KernelBrowser $client, string $url, array $data, int $status): array
    {
        $client->request('POST', $url, server: $this->json(), content: json_encode($data ?: new \stdClass()));
        self::assertResponseStatusCodeSame($status, $url);

        return $this->body($client);
    }

    /** @return array<mixed> */
    private function body(KernelBrowser $client): array
    {
        return json_decode((string) $client->getResponse()->getContent(), true) ?? [];
    }

    /** @return array<string, mixed> */
    private function import(KernelBrowser $client, string $csv): array
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'bcsc_csv_');
        file_put_contents($path, $csv);
        $client->request('POST', '/api/admin/import/clients', files: ['file' => new UploadedFile($path, 'clienti.csv', 'text/csv', null, true)]);
        self::assertResponseIsSuccessful();

        return $this->body($client);
    }

    private function vin(): string
    {
        return 'WBA3A5C50EF'.random_int(100000, 999999);
    }

    private function createAdmin(): string
    {
        $c = static::getContainer();
        /** @var EntityManagerInterface $em */
        $em = $c->get(EntityManagerInterface::class);
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = $c->get(UserPasswordHasherInterface::class);
        $admin = new User('ad-'.uniqid().'@bcsc.ro', User::ROLE_SERVICE_ADMIN);
        $admin->setPasswordHash($hasher->hashPassword($admin, 'Parola1234'));
        $em->persist($admin);
        $em->flush();

        return $admin->getEmail();
    }

    private function register(KernelBrowser $client): string
    {
        $email = 'own-'.uniqid().'@example.test';
        $this->post($client, '/api/auth/register', ['email' => $email, 'password' => 'Parola1234', 'consent' => true], 201);

        return $email;
    }

    private function login(KernelBrowser $client, string $email): void
    {
        $this->post($client, '/api/auth/login', ['email' => $email, 'password' => 'Parola1234'], 200);
    }

    /** @return array<string, string> */
    private function json(): array
    {
        return ['CONTENT_TYPE' => 'application/json'];
    }
}
