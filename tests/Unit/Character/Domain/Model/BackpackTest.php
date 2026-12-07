<?php

declare(strict_types=1);

namespace App\Tests\Unit\Character\Domain\Model;

use App\Character\Domain\Exception\BackpackFull;
use App\Character\Domain\Exception\ItemNotInBackpack;
use App\Character\Domain\Model\Backpack;
use App\Character\Domain\Model\InventoryBalance;
use App\Character\Domain\Model\Item;
use App\Character\Domain\Model\Slot;
use PHPUnit\Framework\TestCase;

final class BackpackTest extends TestCase
{
    public function testStartsEmptyAndKeepsItemsInOrder(): void
    {
        $backpack = Backpack::empty()->add(self::item('1-1'))->add(self::item('1-2'));

        self::assertSame([], Backpack::empty()->items());
        self::assertSame(['1-1', '1-2'], self::ids($backpack));
    }

    public function testRefusesTheSeventhItem(): void
    {
        $backpack = Backpack::empty();
        for ($place = 1; $place <= InventoryBalance::BACKPACK_CAPACITY; ++$place) {
            $backpack = $backpack->add(self::item('1-'.$place));
        }

        $this->expectException(BackpackFull::class);

        $backpack->add(self::item('2-1'));
    }

    public function testFindsAndRemovesAnItemById(): void
    {
        $backpack = Backpack::empty()->add(self::item('1-1'))->add(self::item('1-2'));

        self::assertSame('1-2', $backpack->item('1-2')->id);
        self::assertSame(['1-1'], self::ids($backpack->without('1-2')));
    }

    public function testFindsAnItemByItsPlace(): void
    {
        $backpack = Backpack::empty()->add(self::item('1-1'))->add(self::item('1-2'));

        self::assertSame('1-2', $backpack->itemAt(1)->id);

        $this->expectException(ItemNotInBackpack::class);
        $backpack->itemAt(2);
    }

    public function testFailsForAMissingItem(): void
    {
        $this->expectException(ItemNotInBackpack::class);

        Backpack::empty()->without('1-1');
    }

    public function testRoundTripsThroughAnArray(): void
    {
        $backpack = Backpack::empty()->add(self::item('1-1'));

        self::assertEquals($backpack, Backpack::fromArray($backpack->toArray()));
    }

    private static function item(string $id): Item
    {
        return Item::forLevel($id, Slot::Gloves, 1, 1);
    }

    /**
     * @return list<string>
     */
    private static function ids(Backpack $backpack): array
    {
        return array_map(static fn (Item $item): string => $item->id, $backpack->items());
    }
}
