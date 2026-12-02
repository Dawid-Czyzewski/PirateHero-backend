<?php

declare(strict_types=1);

namespace App\Tests\Unit\Character\Domain\Model;

use App\Character\Domain\Model\Equipment;
use App\Character\Domain\Model\Item;
use App\Character\Domain\Model\Slot;
use PHPUnit\Framework\TestCase;

final class EquipmentTest extends TestCase
{
    public function testStartsWithEveryCharacterSlotEmpty(): void
    {
        self::assertSame(['gloves' => null, 'shorts' => null, 'shoes' => null, 'accessory' => null], Equipment::empty()->toArray());
        self::assertSame([], Equipment::empty()->wornItems());
    }

    public function testPutsAnItemIntoItsSlot(): void
    {
        $shoes = Item::forLevel('1-3', Slot::Shoes, 2, 3);
        $equipment = Equipment::empty()->with(Slot::Shoes, $shoes);

        self::assertSame($shoes, $equipment->itemIn(Slot::Shoes));
        self::assertNull($equipment->itemIn(Slot::Gloves));
        self::assertSame([$shoes], $equipment->wornItems());
    }

    public function testRoundTripsThroughAnArrayAndIgnoresUnknownSlots(): void
    {
        $equipment = Equipment::empty()->with(Slot::Gloves, Item::forLevel('1-1', Slot::Gloves, 1, 2));
        $saved = [...$equipment->toArray(), 'hat' => null];

        self::assertEquals($equipment, Equipment::fromArray($saved));
        self::assertSame(['id' => '1-1', 'slot' => 'gloves', 'tier' => 1, 'level' => 2], $equipment->toArray()['gloves']);
    }
}
