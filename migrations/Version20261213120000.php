<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261213120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Quest boards: three timed quest offers and the active quest of each character';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE quest_boards (id UUID NOT NULL, offers JSON NOT NULL, active JSON DEFAULT NULL, PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE quest_boards ADD CONSTRAINT fk_quest_boards_character_id FOREIGN KEY (id) REFERENCES characters (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE quest_boards');
    }
}
