<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202190000 extends AbstractMigration
{
    private const LEGACY_LEVEL = 1;

    public function getDescription(): string
    {
        return 'Items become level-based instances (owned catalog items turn into level 1 items) and every character gets a shop offer';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE characters ADD shop_offer JSON DEFAULT \'{"serial":0,"level":0,"stockedAt":null,"tiles":[]}\' NOT NULL');
        $this->addSql('ALTER TABLE characters ALTER shop_offer DROP DEFAULT');

        foreach ($this->connection->fetchAllAssociative('SELECT id, equipment, backpack FROM characters') as $row) {
            $number = 0;
            $equipment = array_map(
                static function (?string $catalogId) use (&$number): ?array {
                    return null === $catalogId ? null : self::instance($catalogId, ++$number);
                },
                json_decode((string) $row['equipment'], true, flags: \JSON_THROW_ON_ERROR),
            );
            $backpack = array_map(
                static function (string $catalogId) use (&$number): array {
                    return self::instance($catalogId, ++$number);
                },
                json_decode((string) $row['backpack'], true, flags: \JSON_THROW_ON_ERROR),
            );

            $this->addSql('UPDATE characters SET equipment = :equipment, backpack = :backpack WHERE id = :id', [
                'equipment' => json_encode($equipment, \JSON_THROW_ON_ERROR),
                'backpack' => json_encode($backpack, \JSON_THROW_ON_ERROR),
                'id' => $row['id'],
            ]);
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE characters DROP shop_offer');
        $this->addSql('UPDATE characters SET equipment = \'{"gloves":null,"shorts":null,"shoes":null,"accessory":null}\', backpack = \'[]\'');
    }

    /**
     * @return array{id: string, slot: string, tier: int, level: int}
     */
    private static function instance(string $catalogId, int $number): array
    {
        [$slot, $tier] = explode('-', $catalogId);

        return ['id' => \sprintf('0-%d', $number), 'slot' => $slot, 'tier' => (int) $tier, 'level' => self::LEGACY_LEVEL];
    }
}
