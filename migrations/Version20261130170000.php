<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261130170000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Character fame (0 for existing characters) and the duels log used for rematch cooldowns';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE characters ADD fame INT DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE characters ALTER fame DROP DEFAULT');
        $this->addSql('CREATE TABLE duels (id UUID NOT NULL, attacker_id UUID NOT NULL, defender_id UUID NOT NULL, fought_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, attacker_won BOOLEAN NOT NULL, attacker_fame_change INT NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_duels_attacker_defender_fought_at ON duels (attacker_id, defender_id, fought_at)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE duels');
        $this->addSql('ALTER TABLE characters DROP fame');
    }
}
