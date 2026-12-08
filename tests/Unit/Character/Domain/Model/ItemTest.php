<?php

declare(strict_types=1);

namespace App\Tests\Unit\Character\Domain\Model;

use App\Character\Domain\Exception\InvalidCharacterData;
use App\Character\Domain\Model\Item;
use App\Character\Domain\Model\Slot;
use App\Character\Domain\Model\Stat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ItemTest extends TestCase
{
    /**
     * @return iterable<string, array{Slot, int, int, int, int}>
     */
    public static function scaling(): iterable
    {
        yield 'common at level 1' => [Slot::Gloves, 1, 1, 1, 15];
        yield 'master at level 1' => [Slot::Gloves, 3, 1, 2, 100];
        yield 'common at level 6' => [Slot::Shorts, 1, 6, 3, 90];
        yield 'rare at level 6' => [Slot::Shoes, 2, 6, 6, 240];
        yield 'master at level 6' => [Slot::Accessory, 3, 6, 9, 600];
    }

    #[DataProvider('scaling')]
    public function testBonusAndPriceGrowWithLevelAndTier(Slot $slot, int $tier, int $level, int $bonus, int $price): void
    {
        $item = Item::forLevel('1-1', $slot, $tier, $level);

        self::assertSame($bonus, $item->bonusValue);
        self::assertSame($price, $item->price);
        self::assertSame(max(1, intdiv($price, 4)), $item->sellPrice);
    }

    public function testSlotDecidesTheStatAndTierDecidesTheName(): void
    {
        $item = Item::forLevel('1-1', Slot::Shoes, 3, 4);

        self::assertSame(Stat::Technique, $item->bonusStat);
        self::assertSame(Item::NAMES['shoes'][3], $item->name);
    }

    public function testRoundTripsThroughAnArray(): void
    {
        $item = Item::forLevel('2-5', Slot::Accessory, 2, 7);

        self::assertSame(['id' => '2-5', 'slot' => 'accessory', 'tier' => 2, 'level' => 7], $item->toArray());
        self::assertEquals($item, Item::fromArray($item->toArray()));
    }

    public function testRejectsAnUnknownTier(): void
    {
        $this->expectException(InvalidCharacterData::class);

        Item::forLevel('1-1', Slot::Gloves, 4, 1);
    }

    public function testRejectsLevelZero(): void
    {
        $this->expectException(InvalidCharacterData::class);

        Item::forLevel('1-1', Slot::Gloves, 1, 0);
    }
}
