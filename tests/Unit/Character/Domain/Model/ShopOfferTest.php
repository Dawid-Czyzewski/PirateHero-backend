<?php

declare(strict_types=1);

namespace App\Tests\Unit\Character\Domain\Model;

use App\Character\Domain\Exception\ItemNotFound;
use App\Character\Domain\Model\InventoryBalance;
use App\Character\Domain\Model\Item;
use App\Character\Domain\Model\ShopOffer;
use App\Character\Domain\Model\Slot;
use App\Tests\Double\Character\ScriptedShop;
use App\Tests\Double\Shared\SequenceRandomIntProvider;
use PHPUnit\Framework\TestCase;

final class ShopOfferTest extends TestCase
{
    private const NOW = '2026-12-06 12:00:00';

    public function testAnEmptyOfferIsStaleAndHasAFreeReroll(): void
    {
        self::assertTrue(ShopOffer::none()->isStaleFor(1));
        self::assertSame(0, ShopOffer::none()->freeRerollInSeconds(self::now()));
        self::assertSame([], ShopOffer::none()->tiles());
    }

    public function testRestocksNineTilesForTheLevelWithRolledSlotsAndTiers(): void
    {
        $offer = self::stocked(4);

        self::assertCount(InventoryBalance::SHOP_TILES, $offer->tiles());
        self::assertSame(
            [['1-1', Slot::Gloves, 1], ['1-2', Slot::Shorts, 1], ['1-3', Slot::Shoes, 1], ['1-4', Slot::Accessory, 1], ['1-5', Slot::Gloves, 2], ['1-6', Slot::Gloves, 3]],
            array_map(static fn (?Item $item): array => [$item?->id, $item?->slot, $item?->tier], \array_slice($offer->tiles(), 0, 6)),
        );
        self::assertSame([4], array_values(array_unique(array_map(static fn (?Item $item): ?int => $item?->level, $offer->tiles()))));
    }

    public function testStaysUntilTheLevelChangesOrTheTileCountIsOld(): void
    {
        $offer = self::stocked(3);
        $sixTiles = ShopOffer::fromArray(['serial' => 1, 'level' => 3, 'tiles' => \array_slice($offer->toArray()['tiles'], 0, 6)]);

        self::assertFalse($offer->isStaleFor(3));
        self::assertTrue($offer->isStaleFor(4));
        self::assertTrue($sixTiles->isStaleFor(3));
    }

    public function testAFreeRerollStartsTheTwentyFourHourCountdown(): void
    {
        $offer = self::stocked(1)->restocked(1, SequenceRandomIntProvider::always(1), self::now());

        self::assertSame('2-1', $offer->tiles()[0]?->id);
        self::assertSame(24 * 3600, $offer->freeRerollInSeconds(self::now()));
        self::assertSame(1, $offer->freeRerollInSeconds(new \DateTimeImmutable('2026-12-07 11:59:59')));
        self::assertSame(0, $offer->freeRerollInSeconds(new \DateTimeImmutable('2026-12-07 12:00:00')));
    }

    public function testAPaidOrLevelUpRestockKeepsTheFreeRerollCountdown(): void
    {
        $offer = self::stocked(1)->restocked(1, SequenceRandomIntProvider::always(1), self::now())->restocked(2, SequenceRandomIntProvider::always(1));

        self::assertSame(24 * 3600, $offer->freeRerollInSeconds(self::now()));
    }

    public function testSoldItemLeavesAnEmptyTile(): void
    {
        $offer = self::stocked(1)->without(ScriptedShop::SHOES);

        self::assertNull($offer->tiles()[2]);
        self::assertCount(InventoryBalance::SHOP_TILES, $offer->tiles());

        $this->expectException(ItemNotFound::class);
        $offer->item(ScriptedShop::SHOES);
    }

    public function testRoundTripsThroughAnArrayAndReadsOffersSavedBeforeFreeRerolls(): void
    {
        $offer = self::stocked(2)->restocked(2, ScriptedShop::random(), self::now())->without('2-1');
        $legacy = ['serial' => 1, 'level' => 2, 'stockedAt' => '2026-12-01T12:00:00+00:00', 'tiles' => []];

        self::assertEquals($offer, ShopOffer::fromArray($offer->toArray()));
        self::assertStringStartsWith('2026-12-06T12:00:00', (string) $offer->toArray()['lastFreeRerollAt']);
        self::assertSame(0, ShopOffer::fromArray($legacy)->freeRerollInSeconds(self::now()));
    }

    private static function stocked(int $level): ShopOffer
    {
        return ShopOffer::none()->restocked($level, ScriptedShop::random());
    }

    private static function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable(self::NOW);
    }
}
