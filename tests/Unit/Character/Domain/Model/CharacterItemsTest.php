<?php

declare(strict_types=1);

namespace App\Tests\Unit\Character\Domain\Model;

use App\Character\Domain\Exception\BackpackFull;
use App\Character\Domain\Exception\BackpackPlaceOccupied;
use App\Character\Domain\Exception\InsufficientGoldTeeth;
use App\Character\Domain\Exception\InsufficientOnions;
use App\Character\Domain\Exception\ItemNotFound;
use App\Character\Domain\Exception\ItemNotInBackpack;
use App\Character\Domain\Exception\SlotEmpty;
use App\Character\Domain\Exception\SlotMismatch;
use App\Character\Domain\Model\Appearance;
use App\Character\Domain\Model\Character;
use App\Character\Domain\Model\CharacterId;
use App\Character\Domain\Model\InventoryBalance;
use App\Character\Domain\Model\Item;
use App\Character\Domain\Model\ItemSource;
use App\Character\Domain\Model\ItemTarget;
use App\Character\Domain\Model\Slot;
use App\Character\Domain\Model\Stat;
use App\Shared\Domain\Model\UserId;
use App\Tests\Double\Character\ScriptedShop;
use App\Tests\Double\Shared\SequenceRandomIntProvider;
use PHPUnit\Framework\TestCase;

final class CharacterItemsTest extends TestCase
{
    private const NOW = '2026-12-06 12:00:00';
    private const COMMON_ITEMS = ['1-1', '1-2', '1-3', '1-4', '1-7', '1-8'];

    public function testStartsWithoutItemsAndWithAnEmptyShop(): void
    {
        $character = self::character();

        self::assertSame([], $character->backpack()->items());
        self::assertSame([], $character->equippedItems());
        self::assertSame([], $character->shopOffer()->tiles());
    }

    public function testKeepsTheOfferUntilItGoesStale(): void
    {
        $character = self::stocked();
        $offer = $character->shopOffer();

        $character->restockShopIfStale(SequenceRandomIntProvider::always(1));

        self::assertSame($offer, $character->shopOffer());
    }

    public function testRestocksForTheNewLevelAfterALevelUp(): void
    {
        $character = self::stocked();
        $character->gainExperience(100);

        $character->restockShopIfStale(ScriptedShop::random());

        self::assertSame(2, $character->shopOffer()->item('2-1')->level);
    }

    public function testTheFirstRerollIsFreeAndTheNextOneCostsAGoldTooth(): void
    {
        $character = self::stocked();

        $character->rerollShop(self::now(), ScriptedShop::random());
        self::assertSame(10, $character->wallet()->goldTeeth());
        self::assertSame(24 * 3600, $character->shopOffer()->freeRerollInSeconds(self::now()));

        $character->rerollShop(self::now(), ScriptedShop::random());
        self::assertSame(9, $character->wallet()->goldTeeth());
        self::assertSame('3-1', $character->shopOffer()->tiles()[0]?->id);
    }

    public function testRerollIsFreeAgainAfterTwentyFourHours(): void
    {
        $character = self::stocked();
        $character->rerollShop(self::now(), ScriptedShop::random());

        $character->rerollShop(self::now()->modify('+24 hours'), ScriptedShop::random());

        self::assertSame(10, $character->wallet()->goldTeeth());
    }

    public function testRefusesAPaidRerollWithoutGoldTeeth(): void
    {
        $character = self::stocked();
        for ($reroll = 0; $reroll <= 10; ++$reroll) {
            $character->rerollShop(self::now(), ScriptedShop::random());
        }

        $this->expectException(InsufficientGoldTeeth::class);

        $character->rerollShop(self::now(), ScriptedShop::random());
    }

    public function testBuyingPaysOnionsMovesTheItemToTheBackpackAndEmptiesTheTile(): void
    {
        $character = self::stocked();

        $character->buy(ScriptedShop::GLOVES);

        self::assertSame(85, $character->wallet()->onions());
        self::assertSame([ScriptedShop::GLOVES], self::ids($character->backpack()->items()));
        self::assertNull($character->shopOffer()->tiles()[0]);
    }

    public function testRefusesAnItemThatIsNotOnOffer(): void
    {
        $character = self::stocked();
        $character->buy(ScriptedShop::GLOVES);

        $this->expectException(ItemNotFound::class);

        $character->buy(ScriptedShop::GLOVES);
    }

    public function testRefusesAPurchaseWithoutEnoughOnionsAndKeepsEverything(): void
    {
        $character = self::stocked();
        $character->buy(ScriptedShop::RARE_GLOVES);

        try {
            $character->buy(ScriptedShop::MASTER_GLOVES);
            self::fail('Expected the purchase to be refused.');
        } catch (InsufficientOnions $e) {
            self::assertSame([100, 60], [$e->price, $e->available]);
        }

        self::assertSame(60, $character->wallet()->onions());
        self::assertSame(ScriptedShop::MASTER_GLOVES, $character->shopOffer()->tiles()[5]?->id);
    }

    public function testTheBackpackHoldsSixItems(): void
    {
        $character = self::withFullBackpack();

        try {
            $character->buy('1-9');
            self::fail('Expected a full backpack.');
        } catch (BackpackFull $e) {
            self::assertSame(InventoryBalance::BACKPACK_CAPACITY, $e->capacity);
        }

        self::assertCount(6, $character->backpack()->items());
        self::assertSame(10, $character->wallet()->onions());
    }

    public function testBuysStraightIntoAnEmptySlot(): void
    {
        $character = self::stocked();

        $character->buy(ScriptedShop::GLOVES, ItemTarget::slot(Slot::Gloves));

        self::assertSame(ScriptedShop::GLOVES, $character->equipment()->itemIn(Slot::Gloves)?->id);
        self::assertSame([], $character->backpack()->items());
        self::assertSame(2, $character->effectiveStats()->strength());
    }

    public function testBuyingIntoAnOccupiedSlotSendsTheWornItemToTheBackpack(): void
    {
        $character = self::wearing(ScriptedShop::GLOVES);

        $character->buy(ScriptedShop::RARE_GLOVES, ItemTarget::slot(Slot::Gloves));

        self::assertSame(ScriptedShop::RARE_GLOVES, $character->equipment()->itemIn(Slot::Gloves)?->id);
        self::assertSame([ScriptedShop::GLOVES], self::ids($character->backpack()->items()));
        self::assertSame(45, $character->wallet()->onions());
    }

    public function testRefusesToBuyIntoAnOccupiedSlotWhenTheBackpackIsFull(): void
    {
        $character = self::withFullBackpack();
        $character->earnOnions(100);
        $character->equip(4);
        $character->buy('1-9');
        $onions = $character->wallet()->onions();

        try {
            $character->buy(ScriptedShop::RARE_GLOVES, ItemTarget::slot(Slot::Gloves));
            self::fail('Expected a full backpack.');
        } catch (BackpackFull) {
        }

        self::assertSame('1-7', $character->equipment()->itemIn(Slot::Gloves)?->id);
        self::assertSame($onions, $character->wallet()->onions());
        self::assertSame(ScriptedShop::RARE_GLOVES, $character->shopOffer()->tiles()[4]?->id);
    }

    public function testRefusesToBuyIntoASlotOfAnotherKind(): void
    {
        $this->expectException(SlotMismatch::class);

        self::stocked()->buy(ScriptedShop::GLOVES, ItemTarget::slot(Slot::Shoes));
    }

    public function testSellsABackpackItemForAQuarterOfItsPrice(): void
    {
        $character = self::stocked();
        $character->buy(ScriptedShop::RARE_GLOVES);
        $character->buy(ScriptedShop::GLOVES);

        $earned = $character->sell(ItemSource::backpack(0));

        self::assertSame(10, $earned);
        self::assertSame(45 + 10, $character->wallet()->onions());
        self::assertSame([null, ScriptedShop::GLOVES, null, null, null, null], self::places($character));
    }

    public function testSellsAWornItemAndDropsItsBonus(): void
    {
        $character = self::wearing(ScriptedShop::SHORTS);

        $earned = $character->sell(ItemSource::slot(Slot::Shorts));

        self::assertSame(3, $earned);
        self::assertNull($character->equipment()->itemIn(Slot::Shorts));
        self::assertSame(1, $character->effectiveStats()->endurance());
        self::assertSame(15, $character->maxHp());
    }

    public function testRefusesToSellFromAnEmptyBackpackPlace(): void
    {
        $this->expectException(ItemNotInBackpack::class);

        self::stocked()->sell(ItemSource::backpack(0));
    }

    public function testRefusesToSellFromAnEmptySlot(): void
    {
        $this->expectException(SlotEmpty::class);

        self::stocked()->sell(ItemSource::slot(Slot::Shoes));
    }

    public function testEquippingSwapsTheWornItemBackIntoTheBackpack(): void
    {
        $character = self::stocked();
        $character->buy(ScriptedShop::GLOVES);
        $character->buy(ScriptedShop::RARE_GLOVES);
        $character->buy(ScriptedShop::SHOES);

        $character->equip(0);
        $character->equip(1);

        self::assertSame(ScriptedShop::RARE_GLOVES, $character->equipment()->itemIn(Slot::Gloves)?->id);
        self::assertSame([null, ScriptedShop::GLOVES, ScriptedShop::SHOES, null, null, null], self::places($character));
    }

    public function testRefusesAnItemThatIsNotInTheBackpack(): void
    {
        $this->expectException(ItemNotInBackpack::class);

        self::stocked()->equip(0);
    }

    public function testUnequippingReturnsTheItemToTheBackpack(): void
    {
        $character = self::wearing(ScriptedShop::SHORTS);

        $character->unequip(Slot::Shorts);

        self::assertNull($character->equipment()->itemIn(Slot::Shorts));
        self::assertSame([ScriptedShop::SHORTS], self::ids($character->backpack()->items()));
    }

    public function testRefusesToUnequipAnEmptySlot(): void
    {
        $this->expectException(SlotEmpty::class);

        self::character()->unequip(Slot::Accessory);
    }

    public function testRefusesToUnequipIntoAFullBackpack(): void
    {
        $character = self::withFullBackpack();
        $character->equip(1);
        $character->earnOnions(15);
        $character->buy('1-9');

        $this->expectException(BackpackFull::class);

        $character->unequip(Slot::Shorts);
    }

    public function testWornItemsRaiseEffectiveStatsAndHitPointsButNotBaseStats(): void
    {
        $character = self::wearing(ScriptedShop::GLOVES, ScriptedShop::SHORTS);
        $character->train(Stat::Endurance, self::now());

        self::assertSame(1, $character->stats()->strength());
        self::assertSame(2, $character->stats()->endurance());
        self::assertSame(2, $character->effectiveStats()->strength());
        self::assertSame(3, $character->effectiveStats()->endurance());
        self::assertSame(1, $character->effectiveStats()->technique());
        self::assertSame(3 * 10 + 1 * 5, $character->maxHp());
    }

    public function testBuysIntoTheChosenBackpackPlace(): void
    {
        $character = self::stocked();

        $character->buy(ScriptedShop::GLOVES, ItemTarget::backpack(4));
        $character->buy(ScriptedShop::SHOES);

        self::assertSame([ScriptedShop::SHOES, null, null, null, ScriptedShop::GLOVES, null], self::places($character));
    }

    public function testRefusesToBuyIntoATakenBackpackPlaceAndKeepsEverything(): void
    {
        $character = self::stocked();
        $character->buy(ScriptedShop::GLOVES, ItemTarget::backpack(2));

        try {
            $character->buy(ScriptedShop::SHOES, ItemTarget::backpack(2));
            self::fail('Expected the place to be taken.');
        } catch (BackpackPlaceOccupied $e) {
            self::assertSame(2, $e->index);
        }

        self::assertSame([null, null, ScriptedShop::GLOVES, null, null, null], self::places($character));
        self::assertSame(85, $character->wallet()->onions());
        self::assertSame(ScriptedShop::SHOES, $character->shopOffer()->tiles()[2]?->id);
    }

    public function testEquippingSendsTheWornItemBackToTheSamePlace(): void
    {
        $character = self::wearing(ScriptedShop::GLOVES);
        $character->buy(ScriptedShop::SHOES, ItemTarget::backpack(0));
        $character->buy(ScriptedShop::RARE_GLOVES, ItemTarget::backpack(3));

        $character->equip(3);

        self::assertSame(ScriptedShop::RARE_GLOVES, $character->equipment()->itemIn(Slot::Gloves)?->id);
        self::assertSame([ScriptedShop::SHOES, null, null, ScriptedShop::GLOVES, null, null], self::places($character));
    }

    public function testUnequipsIntoTheChosenEmptyPlace(): void
    {
        $character = self::wearing(ScriptedShop::SHORTS);

        $character->unequip(Slot::Shorts, 5);

        self::assertNull($character->equipment()->itemIn(Slot::Shorts));
        self::assertSame([null, null, null, null, null, ScriptedShop::SHORTS], self::places($character));
    }

    public function testUnequippingOntoAnItemOfTheSameSlotSwapsThem(): void
    {
        $character = self::wearing(ScriptedShop::GLOVES);
        $character->buy(ScriptedShop::RARE_GLOVES, ItemTarget::backpack(2));

        $character->unequip(Slot::Gloves, 2);

        self::assertSame(ScriptedShop::RARE_GLOVES, $character->equipment()->itemIn(Slot::Gloves)?->id);
        self::assertSame([null, null, ScriptedShop::GLOVES, null, null, null], self::places($character));
    }

    public function testRefusesToUnequipOntoAnItemOfAnotherSlot(): void
    {
        $character = self::wearing(ScriptedShop::GLOVES);
        $character->buy(ScriptedShop::SHOES, ItemTarget::backpack(1));

        try {
            $character->unequip(Slot::Gloves, 1);
            self::fail('Expected the place to be taken.');
        } catch (BackpackPlaceOccupied $e) {
            self::assertSame(1, $e->index);
        }

        self::assertSame(ScriptedShop::GLOVES, $character->equipment()->itemIn(Slot::Gloves)?->id);
        self::assertSame([null, ScriptedShop::SHOES, null, null, null, null], self::places($character));
    }

    public function testMovesItemsInsideTheBackpack(): void
    {
        $character = self::stocked();
        $character->buy(ScriptedShop::GLOVES);
        $character->buy(ScriptedShop::SHOES);

        $character->moveInBackpack(0, 3);
        $character->moveInBackpack(1, 3);

        self::assertSame([null, ScriptedShop::GLOVES, null, ScriptedShop::SHOES, null, null], self::places($character));
    }

    private static function wearing(string ...$itemIds): Character
    {
        $character = self::stocked();
        foreach ($itemIds as $itemId) {
            $place = $character->backpack()->firstFreePlace();
            $character->buy($itemId);
            $character->equip($place);
        }

        return $character;
    }

    private static function withFullBackpack(): Character
    {
        $character = self::stocked();
        foreach (self::COMMON_ITEMS as $itemId) {
            $character->buy($itemId);
        }

        return $character;
    }

    private static function stocked(): Character
    {
        $character = self::character();
        ScriptedShop::stock($character);

        return $character;
    }

    private static function character(): Character
    {
        return Character::create(
            CharacterId::fromString('01a1a3a0-0000-7000-8000-000000000001'),
            UserId::fromString('01a1a31d-3df0-7194-80d3-f04533ffb060'),
            new Appearance(0, 0, 0, 0, 0),
            self::now(),
        );
    }

    private static function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable(self::NOW);
    }

    /**
     * @return list<string|null>
     */
    private static function places(Character $character): array
    {
        return array_map(static fn (?Item $item): ?string => $item?->id, $character->backpack()->places());
    }

    /**
     * @param list<Item> $items
     *
     * @return list<string>
     */
    private static function ids(array $items): array
    {
        return array_map(static fn (Item $item): string => $item->id, $items);
    }
}
