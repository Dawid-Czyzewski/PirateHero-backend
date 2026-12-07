<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261206190000 extends AbstractMigration
{
    private const BACKPACK_CAPACITY = 6;
    private const PRICE_PER_LEVEL = [1 => 15, 2 => 40, 3 => 100];
    private const SELL_PERCENT = 25;
    private const MIN_SELL_PRICE = 1;

    public function getDescription(): string
    {
        return 'Backpack shrinks to 6 places: items past the limit are sold for 25% of their price, min 1 onion';
    }

    public function up(Schema $schema): void
    {
        foreach ($this->connection->fetchAllAssociative('SELECT id, backpack, onions FROM characters') as $row) {
            $backpack = json_decode((string) $row['backpack'], true, flags: \JSON_THROW_ON_ERROR);
            if (!\is_array($backpack) || \count($backpack) <= self::BACKPACK_CAPACITY) {
                continue;
            }

            $earned = array_sum(array_map(self::sellPrice(...), \array_slice($backpack, self::BACKPACK_CAPACITY)));
            $this->addSql('UPDATE characters SET backpack = :backpack, onions = onions + :earned WHERE id = :id', [
                'backpack' => json_encode(\array_slice($backpack, 0, self::BACKPACK_CAPACITY), \JSON_THROW_ON_ERROR),
                'earned' => $earned,
                'id' => $row['id'],
            ]);
        }
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Items sold past the backpack limit cannot be restored.');
    }

    /**
     * @param array{tier: int, level: int} $item
     */
    private static function sellPrice(array $item): int
    {
        return max(self::MIN_SELL_PRICE, intdiv(self::PRICE_PER_LEVEL[$item['tier']] * $item['level'] * self::SELL_PERCENT, 100));
    }
}
