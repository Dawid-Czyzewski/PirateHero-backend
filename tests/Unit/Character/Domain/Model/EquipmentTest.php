<?php

declare(strict_types=1);

namespace App\Tests\Unit\Character\Domain\Model;

use App\Character\Domain\Model\Equipment;
use App\Character\Domain\Model\Slot;
use PHPUnit\Framework\TestCase;

final class EquipmentTest extends TestCase
{
    public function testStartsWithEveryCharacterSlotEmpty(): void
    {
        self::assertSame(['gloves' => null, 'shorts' => null, 'shoes' => null, 'accessory' => null], Equipment::empty()->toArray());
        self::assertSame([], Equipment::empty()->wornItemIds());
    }

    public function testPutsAnItemIntoItsSlot(): void
    {
        $equipment = Equipment::empty()->with(Slot::Shoes, 'shoes-2');

        self::assertSame('shoes-2', $equipment->itemIn(Slot::Shoes));
        self::assertNull($equipment->itemIn(Slot::Gloves));
        self::assertSame(['shoes-2'], $equipment->wornItemIds());
    }

    public function testRestoresSavedSlotsAndIgnoresUnknownKeys(): void
    {
        $equipment = Equipment::fromArray(['gloves' => 'gloves-1', 'hat' => 'hat-1']);

        self::assertSame(['gloves' => 'gloves-1', 'shorts' => null, 'shoes' => null, 'accessory' => null], $equipment->toArray());
    }
}
