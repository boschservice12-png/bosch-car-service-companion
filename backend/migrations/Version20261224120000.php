<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Tabel nou; nu atinge date existente. */
final class Version20261224120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'password_resets: coduri de unică folosință pentru o parolă nouă';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE password_resets (
            id CHAR(36) NOT NULL,
            user_id CHAR(36) NOT NULL,
            code_hash VARCHAR(64) NOT NULL,
            created_by_id CHAR(36) DEFAULT NULL,
            created_at TIMESTAMP(0) WITH TIME ZONE NOT NULL,
            expires_at TIMESTAMP(0) WITH TIME ZONE NOT NULL,
            closed_at TIMESTAMP(0) WITH TIME ZONE DEFAULT NULL,
            attempt_count INT DEFAULT 0 NOT NULL,
            PRIMARY KEY (id)
        )');
        $this->addSql('CREATE INDEX IDX_9EDAFEA1A76ED395 ON password_resets (user_id)');
        $this->addSql('CREATE INDEX IDX_9EDAFEA1B03A8386 ON password_resets (created_by_id)');
        $this->addSql('ALTER TABLE password_resets ADD CONSTRAINT FK_password_resets_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE password_resets ADD CONSTRAINT FK_password_resets_created_by FOREIGN KEY (created_by_id) REFERENCES users (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE password_resets');
    }
}
