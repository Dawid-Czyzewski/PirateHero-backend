<?php

declare(strict_types=1);

namespace App\Tests\Unit\Character\Domain\Model;

use App\Character\Domain\Exception\BackpackFull;
use App\Character\Domain\Exception\BackpackPlaceOccupied;
use App\Character\Domain\Exception\BackpackPlaceOutOfRange;
use App\Character\Domain\Exception\ItemNotInBackpack;
use App\Character\Domain\Model\Backpack;
use App\Character\Domain\Model\InventoryBalance;
use App\Character\Domain\Model\Item;
use App\Character\Domain\Model\Slot;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BackpackTest extends TestCase
{
    public function testStartsWithSixEmptyPlaces(): void
    {
        self::assertSame([null, null, null, null, null, null], Backpack::empty()->places());
        self::assertSame([], Backpack::empty()->items());
    }

    public function testAddFillsTheFirstFreePlace(): void
    {
        $backpack = Backpack::empty()->placeAt(0, self::item('1-1'))->placeAt(2, self::item('1-3'))->add(self::item('1-2'));

        self::assertSame(['1-1', '1-2', '1-3', null, null, null], self::ids($backpack));
    }

    public function testPutsAnItemExactlyInTheChosenPlace(): void
    {
        $backpack = Backpack::empty()->placeAt(4, self::item('1-1'));

        self::assertSame([null, null, null, null, '1-1', null], self::ids($backpack));
        self::assertSame(0, $backpack->firstFreePlace());
    }

    public function testRefusesATakenPlaceInsteadOfPickingAnotherOne(): void
    {
        $backpack = Backpack::empty()->placeAt(3, self::item('1-1'));

        try {
            $backpack->placeAt(3, self::item('1-2'));
            self::fail('Expected the place to be taken.');
        } catch (BackpackPlaceOccupied $e) {
            self::assertSame(3, $e->index);
        }
        self::assertSame([null, null, null, '1-1', null, null], self::ids($backpack));
    }

    public function testRefusesTheSeventhItem(): void
    {
        $backpack = self::full();

        $this->expectException(BackpackFull::class);

        $backpack->add(self::item('2-1'));
    }

    public function testTakingAnItemLeavesAHoleAndKeepsTheOthersInPlace(): void
    {
        $backpack = self::full()->takeAt(1);

        self::assertSame(['1-1', null, '1-3', '1-4', '1-5', '1-6'], self::ids($backpack));
        self::assertSame(1, $backpack->firstFreePlace());
    }

    public function testFailsForAnEmptyPlace(): void
    {
        $this->expectException(ItemNotInBackpack::class);

        Backpack::empty()->takeAt(2);
    }

    public function testMovesAnItemToAnEmptyPlace(): void
    {
        $backpack = Backpack::empty()->placeAt(0, self::item('1-1'))->move(0, 5);

        self::assertSame([null, null, null, null, null, '1-1'], self::ids($backpack));
    }

    public function testMovingOntoAnotherItemSwapsThem(): void
    {
        $backpack = self::full()->move(0, 4);

        self::assertSame(['1-5', '1-2', '1-3', '1-4', '1-1', '1-6'], self::ids($backpack));
    }

    public function testMovingToTheSamePlaceChangesNothing(): void
    {
        $backpack = self::full();

        self::assertSame($backpack, $backpack->move(2, 2));
    }

    public function testRefusesToMoveFromAnEmptyPlace(): void
    {
        $this->expectException(ItemNotInBackpack::class);

        Backpack::empty()->move(1, 2);
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function placesOutOfRange(): iterable
    {
        yield 'negative' => [-1];
        yield 'past the last place' => [InventoryBalance::BACKPACK_CAPACITY];
    }

    #[DataProvider('placesOutOfRange')]
    public function testRefusesPlacesOutsideTheBackpack(int $index): void
    {
        $this->expectException(BackpackPlaceOutOfRange::class);

        Backpack::empty()->placeAt($index, self::item('1-1'));
    }

    public function testRoundTripsThroughAnArrayWithEmptyPlaces(): void
    {
        $backpack = Backpack::empty()->placeAt(2, self::item('1-1'))->placeAt(5, self::item('1-2'));

        self::assertSame([null, null, self::item('1-1')->toArray(), null, null, self::item('1-2')->toArray()], $backpack->toArray());
        self::assertEquals($backpack, Backpack::fromArray($backpack->toArray()));
    }

    public function testReadsAnOldShortListIntoTheFirstPlaces(): void
    {
        $backpack = Backpack::fromArray([self::item('1-1')->toArray(), self::item('1-2')->toArray()]);

        self::assertSame(['1-1', '1-2', null, null, null, null], self::ids($backpack));
    }

    private static function full(): Backpack
    {
        $backpack = Backpack::empty();
        for ($place = 1; $place <= InventoryBalance::BACKPACK_CAPACITY; ++$place) {
            $backpack = $backpack->add(self::item('1-'.$place));
        }

        return $backpack;
    }

    private static function item(string $id): Item
    {
        return Item::forLevel($id, Slot::Gloves, 1, 1);
    }

    /**
     * @return list<string|null>
     */
    private static function ids(Backpack $backpack): array
    {
        return array_map(static fn (?Item $item): ?string => $item?->id, $backpack->places());
    }
}
