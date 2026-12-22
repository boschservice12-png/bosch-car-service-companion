<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Proprietate confirmată de service. Legăturile existente rămân confirmate dacă
 * provin din import (nu au „vehicle.created" în audit) sau dintr-un cod de activare
 * folosit de proprietarul actual; mașinile adăugate de client devin neconfirmate.
 */
final class Version20261222120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'vehicle_ownerships.verified: datele service-ului doar pentru proprietari confirmați';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE vehicle_ownerships ADD verified BOOLEAN DEFAULT false NOT NULL');
        $this->addSql("UPDATE vehicle_ownerships SET verified = true
            WHERE NOT EXISTS (
                SELECT 1 FROM audit_logs a
                WHERE a.entity_type = 'Vehicle' AND a.action = 'vehicle.created' AND a.entity_id = vehicle_ownerships.vehicle_id
            ) OR EXISTS (
                SELECT 1 FROM vehicle_activation_tokens t
                JOIN customer_profiles p ON p.user_id = t.used_by_id
                WHERE t.vehicle_id = vehicle_ownerships.vehicle_id AND p.id = vehicle_ownerships.customer_profile_id
            )");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE vehicle_ownerships DROP verified');
    }
}
