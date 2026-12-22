<?php

declare(strict_types=1);

namespace App\Vehicle\Infrastructure;

use App\Customer\Domain\CustomerProfile;
use App\Vehicle\Domain\Vehicle;
use App\Vehicle\Domain\VehicleOwnership;
use App\Vehicle\Domain\VehicleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

final class DoctrineVehicleRepository implements VehicleRepository
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function save(Vehicle $vehicle): void
    {
        $this->em->persist($vehicle);
        $this->em->flush();
    }

    public function get(Uuid $id): ?Vehicle
    {
        $vehicle = $this->em->find(Vehicle::class, $id);

        return $vehicle instanceof Vehicle && !$vehicle->isDeleted() ? $vehicle : null;
    }

    /** @return Vehicle[] */
    public function findActiveForCustomer(CustomerProfile $customer): array
    {
        return $this->em->createQueryBuilder()
            ->select('v')
            ->from(Vehicle::class, 'v')
            ->join(VehicleOwnership::class, 'o', 'WITH', 'o.vehicle = v')
            ->where('o.customerProfile = :customer')
            ->andWhere('o.active = :active')
            ->andWhere('v.deletedAt IS NULL')
            ->setParameter('customer', $customer)
            ->setParameter('active', true)
            ->getQuery()
            ->getResult();
    }

    public function isActiveOwner(Vehicle $vehicle, CustomerProfile $customer): bool
    {
        return $this->activeOwnership($vehicle, $customer) !== null;
    }

    public function isVerifiedOwner(Vehicle $vehicle, CustomerProfile $customer): bool
    {
        return $this->activeOwnership($vehicle, $customer)?->isVerified() ?? false;
    }

    private function activeOwnership(Vehicle $vehicle, CustomerProfile $customer): ?VehicleOwnership
    {
        return $this->em->createQueryBuilder()
            ->select('o')
            ->from(VehicleOwnership::class, 'o')
            ->where('o.vehicle = :vehicle')
            ->andWhere('o.customerProfile = :customer')
            ->andWhere('o.active = :active')
            ->setParameter('vehicle', $vehicle)
            ->setParameter('customer', $customer)
            ->setParameter('active', true)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /** @return Vehicle[] */
    public function findAllActive(): array
    {
        return $this->em->createQueryBuilder()
            ->select('v')
            ->from(Vehicle::class, 'v')
            ->where('v.deletedAt IS NULL')
            ->orderBy('v.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findActiveByVin(string $vin): ?Vehicle
    {
        return $this->em->createQueryBuilder()
            ->select('v')->from(Vehicle::class, 'v')
            ->where('v.vin = :vin')->andWhere('v.deletedAt IS NULL')
            ->setParameter('vin', $vin)
            ->setMaxResults(1)
            ->getQuery()->getOneOrNullResult();
    }

    public function findActiveOwner(Vehicle $vehicle): ?CustomerProfile
    {
        $ownership = $this->em->createQueryBuilder()
            ->select('o')
            ->from(VehicleOwnership::class, 'o')
            ->where('o.vehicle = :vehicle')
            ->andWhere('o.active = :active')
            ->setParameter('vehicle', $vehicle)
            ->setParameter('active', true)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $ownership?->customerProfile();
    }

    public function assignOwner(Vehicle $vehicle, CustomerProfile $customer, bool $verified = false): void
    {
        $ownership = new VehicleOwnership($vehicle, $customer, $verified);
        $this->em->persist($ownership);
        $this->em->flush();
    }
}
