<?php

declare(strict_types=1);

namespace App\Tests\Integration\Character;

use App\Character\Domain\Model\Appearance;
use App\Character\Domain\Model\Character;
use App\Character\Domain\Model\CharacterId;
use App\Character\Domain\Model\Item;
use App\Character\Domain\Model\Slot;
use App\Character\Domain\Repository\CharacterRepository;
use App\Tests\Factory\UserFactory;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Doctrine\Migrations\DependencyFactory;
use Doctrine\Migrations\Version\Version;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

final class BackpackPlacesMigrationTest extends KernelTestCase
{
    use Factories;
    use ResetDatabase;

    private const MIGRATION = 'DoctrineMigrations\Version20261208120000';

    private CharacterRepository $characters;
    private Connection $connection;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->characters = self::getContainer()->get(CharacterRepository::class);
        $this->connection = self::getContainer()->get(EntityManagerInterface::class)->getConnection();
    }

    public function testTurnsOldListsIntoSixPlacesKeepingTheOrder(): void
    {
        $gloves = Item::forLevel('1-1', Slot::Gloves, 1, 1)->toArray();
        $shoes = Item::forLevel('1-3', Slot::Shoes, 1, 2)->toArray();
        $full = $this->characterWithRawBackpack([$gloves]);
        $partial = $this->characterWithRawBackpack([$shoes, $gloves]);
        $empty = $this->characterWithRawBackpack([]);

        $this->migrate(fn (AbstractMigration $migration) => $migration->up(new Schema()));

        self::assertSame([$gloves, null, null, null, null, null], $this->rawBackpack($full));
        self::assertSame([$shoes, $gloves, null, null, null, null], $this->rawBackpack($partial));
        self::assertSame([null, null, null, null, null, null], $this->rawBackpack($empty));
        self::assertSame(['1-3', '1-1', null, null, null, null], array_map(static fn (?Item $item): ?string => $item?->id, $this->reloaded($partial)->backpack()->places()));
    }

    public function testRunningItTwiceChangesNothing(): void
    {
        $gloves = Item::forLevel('1-1', Slot::Gloves, 1, 1)->toArray();
        $character = $this->characterWithRawBackpack([null, $gloves, null, null, null, null]);

        $this->migrate(fn (AbstractMigration $migration) => $migration->up(new Schema()));

        self::assertSame([null, $gloves, null, null, null, null], $this->rawBackpack($character));
    }

    public function testRollingBackCompactsThePlacesIntoAList(): void
    {
        $gloves = Item::forLevel('1-1', Slot::Gloves, 1, 1)->toArray();
        $shoes = Item::forLevel('1-3', Slot::Shoes, 1, 2)->toArray();
        $character = $this->characterWithRawBackpack([null, $shoes, null, $gloves, null, null]);

        $this->migrate(fn (AbstractMigration $migration) => $migration->down(new Schema()));

        self::assertSame([$shoes, $gloves], $this->rawBackpack($character));
    }

    /**
     * @param callable(AbstractMigration): void $direction
     */
    private function migrate(callable $direction): void
    {
        $factory = self::getContainer()->get('doctrine.migrations.dependency_factory');
        self::assertInstanceOf(DependencyFactory::class, $factory);
        $migration = $factory->getMigrationRepository()->getMigration(new Version(self::MIGRATION))->getMigration();

        $direction($migration);
        foreach ($migration->getSql() as $query) {
            $this->connection->executeStatement($query->getStatement(), $query->getParameters(), $query->getTypes());
        }
    }

    /**
     * @param list<array<string, mixed>|null> $backpack
     */
    private function characterWithRawBackpack(array $backpack): string
    {
        $character = Character::create($this->characters->nextIdentity(), UserFactory::createOne()->id(), new Appearance(0, 0, 0, 0, 0), new \DateTimeImmutable('2026-12-08 12:00:00'));
        $this->characters->save($character);
        $this->connection->executeStatement('UPDATE characters SET backpack = ? WHERE id = ?', [json_encode($backpack, \JSON_THROW_ON_ERROR), $character->id()->toString()]);

        return $character->id()->toString();
    }

    private function rawBackpack(string $characterId): mixed
    {
        return json_decode((string) $this->connection->fetchOne('SELECT backpack FROM characters WHERE id = ?', [$characterId]), true, flags: \JSON_THROW_ON_ERROR);
    }

    private function reloaded(string $characterId): Character
    {
        self::getContainer()->get(EntityManagerInterface::class)->clear();
        $character = $this->characters->ofId(CharacterId::fromString($characterId));
        self::assertInstanceOf(Character::class, $character);

        return $character;
    }
}
