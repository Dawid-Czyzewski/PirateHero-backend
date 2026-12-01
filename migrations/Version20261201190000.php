<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261201190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Character equipment slots and backpack, empty for existing characters';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE characters ADD equipment JSON DEFAULT \'{"gloves":null,"shorts":null,"shoes":null,"accessory":null}\' NOT NULL');
        $this->addSql('ALTER TABLE characters ADD backpack JSON DEFAULT \'[]\' NOT NULL');
        $this->addSql('ALTER TABLE characters ALTER equipment DROP DEFAULT');
        $this->addSql('ALTER TABLE characters ALTER backpack DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE characters DROP equipment');
        $this->addSql('ALTER TABLE characters DROP backpack');
    }
}
