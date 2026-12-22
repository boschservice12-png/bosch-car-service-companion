<?php

declare(strict_types=1);

namespace App\Vehicle\Domain;

use App\Customer\Domain\CustomerProfile;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Legătura proprietar↔vehicul. Un vehicul are cel mult un proprietar `active`
 * la un moment dat (istoricul de proprietari este suportat prin `active=false`).
 */
#[ORM\Entity]
#[ORM\Table(name: 'vehicle_ownerships')]
#[ORM\Index(name: 'ix_ownership_customer', columns: ['customer_profile_id'])]
#[ORM\UniqueConstraint(name: 'ux_vehicle_active_owner', columns: ['vehicle_id'], options: ['where' => '(active = true)'])]
class VehicleOwnership
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: Vehicle::class)]
    #[ORM\JoinColumn(nullable: false)]
    private Vehicle $vehicle;

    #[ORM\ManyToOne(targetEntity: CustomerProfile::class)]
    #[ORM\JoinColumn(nullable: false)]
    private CustomerProfile $customerProfile;

    #[ORM\Column]
    private bool $active = true;

    /**
     * Proprietate CONFIRMATĂ de service (cod de activare sau evidența importată).
     * Un VIN se citește de pe parbriz: cine adaugă singur o mașină o poate urmări,
     * dar nu vede datele service-ului despre ea până nu e confirmată.
     */
    #[ORM\Column(options: ['default' => false])]
    private bool $verified = false;

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $validFrom;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $validTo = null;

    public function __construct(Vehicle $vehicle, CustomerProfile $customerProfile, bool $verified = false)
    {
        $this->id = Uuid::v7();
        $this->vehicle = $vehicle;
        $this->customerProfile = $customerProfile;
        $this->verified = $verified;
        $this->validFrom = new \DateTimeImmutable('today');
    }

    public function id(): Uuid
    {
        return $this->id;
    }

    public function vehicle(): Vehicle
    {
        return $this->vehicle;
    }

    public function customerProfile(): CustomerProfile
    {
        return $this->customerProfile;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function isVerified(): bool
    {
        return $this->verified;
    }

    public function verify(): void
    {
        $this->verified = true;
    }

    public function release(): void
    {
        $this->active = false;
        $this->validTo = new \DateTimeImmutable('today');
    }

    /**
     * Schimbă proprietarul activ pe această legătură (activare cu cod). Fostul
     * proprietar pierde accesul, noul proprietar îl primește. Schimbarea e
     * consemnată în jurnalul de audit de către serviciul de activare. Codul este
     * dovada, deci legătura devine confirmată.
     */
    public function transferTo(CustomerProfile $newOwner): void
    {
        $this->customerProfile = $newOwner;
        $this->verified = true;
        $this->active = true;
        $this->validFrom = new \DateTimeImmutable('today');
        $this->validTo = null;
    }
}
