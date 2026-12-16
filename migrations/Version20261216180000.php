<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261216180000 extends AbstractMigration
{
    private const ACTIVE_DESCRIPTION = 'Robota już zaczęta, zostało ją tylko dokończyć.';
    private const EMPTY_OFFERS = '{"serial":%d,"level":0,"offers":[]}';

    public function getDescription(): string
    {
        return 'Quest energy of each character; quests get a reward profile, description and item reward (active quests keep their time and reward, offers are rolled again)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE characters ADD quest_energy INT DEFAULT 100 NOT NULL');
        $this->addSql('ALTER TABLE characters ADD quest_energy_updated_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP NOT NULL');
        $this->addSql('ALTER TABLE characters ALTER quest_energy DROP DEFAULT');
        $this->addSql('ALTER TABLE characters ALTER quest_energy_updated_at DROP DEFAULT');
        $this->rewriteBoards(static function (array $offer): array {
            $reward = \is_array($offer['reward'] ?? null) ? $offer['reward'] : [];

            return [...$offer, 'profile' => 'experience', 'description' => self::ACTIVE_DESCRIPTION, 'reward' => [...$reward, 'item' => null]];
        });
    }

    public function down(Schema $schema): void
    {
        $this->rewriteBoards(static function (array $offer): array {
            unset($offer['profile'], $offer['description']);
            if (\is_array($offer['reward'] ?? null)) {
                unset($offer['reward']['item']);
            }

            return $offer;
        });
        $this->addSql('ALTER TABLE characters DROP quest_energy');
        $this->addSql('ALTER TABLE characters DROP quest_energy_updated_at');
    }

    /**
     * @param callable(array<mixed>): array<mixed> $rewriteOffer
     */
    private function rewriteBoards(callable $rewriteOffer): void
    {
        foreach ($this->connection->fetchAllAssociative('SELECT id, offers, active FROM quest_boards') as $row) {
            $offers = json_decode((string) $row['offers'], true, flags: \JSON_THROW_ON_ERROR);
            $active = null === $row['active'] ? null : json_decode((string) $row['active'], true, flags: \JSON_THROW_ON_ERROR);
            if (\is_array($active) && \is_array($active['offer'] ?? null)) {
                $active['offer'] = $rewriteOffer($active['offer']);
            }

            $this->addSql('UPDATE quest_boards SET offers = :offers, active = :active WHERE id = :id', [
                'offers' => \sprintf(self::EMPTY_OFFERS, \is_array($offers) ? (int) ($offers['serial'] ?? 0) : 0),
                'active' => null === $active ? null : json_encode($active, \JSON_THROW_ON_ERROR),
                'id' => $row['id'],
            ]);
        }
    }
}
