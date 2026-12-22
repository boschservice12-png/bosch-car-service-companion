<?php

declare(strict_types=1);

namespace App\Tests\Unit\Deadline;

use App\Deadline\Domain\DeadlineSource;
use App\Deadline\Domain\DeadlineType;
use App\Deadline\Domain\VehicleDeadline;
use App\Vehicle\Domain\Vehicle;
use App\Vehicle\Domain\Vin;
use PHPUnit\Framework\TestCase;

final class SupersededDeadlineTest extends TestCase
{
    public function testOnlyALaterTrustedDeadlineOfTheSameTypeAndVehicleSupersedes(): void
    {
        $car = new Vehicle(new Vin('WBA3A5C50EF123456'), 'MS01POP');
        $otherCar = new Vehicle(new Vin('WVWZZZ1KZAW123459'), 'MS02POP');
        $make = static fn (string $date, DeadlineSource $source, DeadlineType $type = DeadlineType::RCA, ?Vehicle $v = null) => new VehicleDeadline($v ?? $car, $type, new \DateTimeImmutable($date), $source);

        $old = $make('2027-01-09', DeadlineSource::SERVICE);

        self::assertTrue($old->isSupersededBy($make('2027-12-20', DeadlineSource::SERVICE)));
        self::assertTrue($old->isSupersededBy($make('2027-12-20', DeadlineSource::IMPORT)));
        self::assertFalse($old->isSupersededBy($make('2027-12-20', DeadlineSource::CLIENT)), 'A customer date must not silence a workshop date.');
        self::assertTrue($make('2027-01-09', DeadlineSource::CLIENT)->isSupersededBy($make('2027-12-20', DeadlineSource::CLIENT)));
        self::assertFalse($old->isSupersededBy($old));
        self::assertFalse($old->isSupersededBy($make('2026-12-20', DeadlineSource::SERVICE)));
        self::assertFalse($old->isSupersededBy($make('2027-12-20', DeadlineSource::SERVICE, DeadlineType::ITP)));
        self::assertFalse($old->isSupersededBy($make('2027-12-20', DeadlineSource::SERVICE, DeadlineType::RCA, $otherCar)));
    }
}
