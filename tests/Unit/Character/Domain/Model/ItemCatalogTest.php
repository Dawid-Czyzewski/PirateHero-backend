<?php

declare(strict_types=1);

namespace App\Tests\Unit\Character\Domain\Model;

use App\Character\Domain\Exception\ItemNotFound;
use App\Character\Domain\Model\Item;
use App\Character\Domain\Model\ItemCatalog;
use App\Character\Domain\Model\Slot;
use App\Character\Domain\Model\Stat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ItemCatalogTest extends TestCase
{
    public function testSellsThreeTiersForEachOfTheFourSlots(): void
    {
        $ids = array_map(static fn (Item $item): string => $item->id, ItemCatalog::all());

        self::assertSame([
            'gloves-1', 'gloves-2', 'gloves-3',
            'shorts-1', 'shorts-2', 'shorts-3',
            'shoes-1', 'shoes-2', 'shoes-3',
            'accessory-1', 'accessory-2', 'accessory-3',
        ], $ids);
    }

    /**
     * @return iterable<string, array{string, Slot, Stat, int, int, int, string}>
     */
    public static function items(): iterable
    {
        yield 'hand wraps' => ['gloves-1', Slot::Gloves, Stat::Strength, 1, 1, 40, 'Bandaże bokserskie'];
        yield 'striped shorts' => ['shorts-2', Slot::Shorts, Stat::Endurance, 2, 3, 200, 'Spodenki z lampasem'];
        yield 'golden shoes' => ['shoes-3', Slot::Shoes, Stat::Technique, 3, 6, 600, 'Złote buty mistrza'];
        yield 'chain' => ['accessory-3', Slot::Accessory, Stat::Charisma, 3, 6, 600, 'Gruby łańcuch'];
    }

    #[DataProvider('items')]
    public function testDerivesBonusLevelAndPriceFromSlotAndTier(string $id, Slot $slot, Stat $stat, int $bonus, int $level, int $price, string $name): void
    {
        $item = ItemCatalog::find($id);

        self::assertSame($slot, $item->slot);
        self::assertSame($stat, $item->bonusStat);
        self::assertSame($bonus, $item->bonusValue);
        self::assertSame($level, $item->requiredLevel);
        self::assertSame($price, $item->price);
        self::assertSame($name, $item->name);
    }

    public function testFailsForAnUnknownItem(): void
    {
        $this->expectException(ItemNotFound::class);

        ItemCatalog::find('gloves-4');
    }
}
