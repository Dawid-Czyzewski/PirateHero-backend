<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261130190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Duels pay medals instead of fame: existing fame moves to medals, fame column dropped';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('UPDATE characters SET medals = medals + fame');
        $this->addSql('ALTER TABLE characters DROP fame');
        $this->addSql('ALTER TABLE duels RENAME COLUMN attacker_fame_change TO attacker_medals_change');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE duels RENAME COLUMN attacker_medals_change TO attacker_fame_change');
        $this->addSql('ALTER TABLE characters ADD fame INT DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE characters ALTER fame DROP DEFAULT');
    }
}
