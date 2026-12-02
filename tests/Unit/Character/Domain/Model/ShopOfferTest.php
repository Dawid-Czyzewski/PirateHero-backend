<?php

declare(strict_types=1);

namespace App\Tests\Unit\Character\Domain\Model;

use App\Character\Domain\Exception\ItemNotFound;
use App\Character\Domain\Model\Item;
use App\Character\Domain\Model\ShopOffer;
use App\Character\Domain\Model\Slot;
use App\Tests\Double\Character\ScriptedShop;
use App\Tests\Double\Shared\SequenceRandomIntProvider;
use PHPUnit\Framework\TestCase;

final class ShopOfferTest extends TestCase
{
    private const NOW = '2026-12-02 12:00:00';

    public function testAnEmptyOfferIsAlwaysStale(): void
    {
        self::assertTrue(ShopOffer::none()->isStaleFor(1, new \DateTimeImmutable(self::NOW)));
        self::assertSame([], ShopOffer::none()->tiles());
    }

    public function testRestocksSixTilesForTheLevelWithRolledSlotsAndTiers(): void
    {
        $offer = self::stocked(4);

        self::assertSame(
            [['1-1', Slot::Gloves, 1], ['1-2', Slot::Shorts, 1], ['1-3', Slot::Shoes, 1], ['1-4', Slot::Accessory, 1], ['1-5', Slot::Gloves, 2], ['1-6', Slot::Gloves, 3]],
            array_map(static fn (?Item $item): array => [$item?->id, $item?->slot, $item?->tier], $offer->tiles()),
        );
        self::assertSame([4], array_values(array_unique(array_map(static fn (?Item $item): ?int => $item?->level, $offer->tiles()))));
    }

    public function testEveryRestockGetsNewItemIds(): void
    {
        $again = self::stocked(1)->restocked(1, new \DateTimeImmutable(self::NOW), SequenceRandomIntProvider::always(1));

        self::assertSame('2-1', $again->tiles()[0]?->id);
    }

    public function testGoesStaleAfterALevelUpOrFourHours(): void
    {
        $offer = self::stocked(3);

        self::assertFalse($offer->isStaleFor(3, new \DateTimeImmutable('2026-12-02 15:59:59')));
        self::assertSame(1, $offer->secondsToRestock(new \DateTimeImmutable('2026-12-02 15:59:59')));
        self::assertTrue($offer->isStaleFor(4, new \DateTimeImmutable(self::NOW)));
        self::assertTrue($offer->isStaleFor(3, new \DateTimeImmutable('2026-12-02 16:00:00')));
        self::assertSame(0, $offer->secondsToRestock(new \DateTimeImmutable('2026-12-02 17:00:00')));
    }

    public function testSoldItemLeavesAnEmptyTile(): void
    {
        $offer = self::stocked(1)->without(ScriptedShop::SHOES);

        self::assertNull($offer->tiles()[2]);
        self::assertCount(6, $offer->tiles());

        $this->expectException(ItemNotFound::class);
        $offer->item(ScriptedShop::SHOES);
    }

    public function testRoundTripsThroughAnArray(): void
    {
        $offer = self::stocked(2)->without(ScriptedShop::GLOVES);

        self::assertEquals($offer, ShopOffer::fromArray($offer->toArray()));
        self::assertStringStartsWith('2026-12-02T12:00:00', (string) $offer->toArray()['stockedAt']);
    }

    private static function stocked(int $level): ShopOffer
    {
        return ShopOffer::none()->restocked($level, new \DateTimeImmutable(self::NOW), ScriptedShop::random());
    }
}
