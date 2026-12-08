<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261208120000 extends AbstractMigration
{
    private const BACKPACK_CAPACITY = 6;

    public function getDescription(): string
    {
        return 'Backpack keeps fixed places: lists become 6 places with null for the empty ones, items keep their order';
    }

    public function up(Schema $schema): void
    {
        $this->rewriteBackpacks(static fn (array $backpack): array => array_pad(array_values($backpack), self::BACKPACK_CAPACITY, null));
    }

    public function down(Schema $schema): void
    {
        $this->rewriteBackpacks(static fn (array $backpack): array => array_values(array_filter($backpack, static fn (mixed $item): bool => null !== $item)));
    }

    /**
     * @param callable(array<mixed>): list<mixed> $rewrite
     */
    private function rewriteBackpacks(callable $rewrite): void
    {
        foreach ($this->connection->fetchAllAssociative('SELECT id, backpack FROM characters') as $row) {
            $backpack = json_decode((string) $row['backpack'], true, flags: \JSON_THROW_ON_ERROR);
            if (!\is_array($backpack)) {
                continue;
            }

            $this->addSql('UPDATE characters SET backpack = :backpack WHERE id = :id', [
                'backpack' => json_encode($rewrite($backpack), \JSON_THROW_ON_ERROR),
                'id' => $row['id'],
            ]);
        }
    }
}
