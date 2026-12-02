<?php

declare(strict_types=1);

namespace App\Tests\Unit\Character\Domain\Model;

use App\Character\Domain\Exception\BackpackFull;
use App\Character\Domain\Exception\InsufficientGoldTeeth;
use App\Character\Domain\Exception\InsufficientOnions;
use App\Character\Domain\Exception\ItemNotFound;
use App\Character\Domain\Exception\ItemNotInBackpack;
use App\Character\Domain\Exception\SlotEmpty;
use App\Character\Domain\Model\Appearance;
use App\Character\Domain\Model\Backpack;
use App\Character\Domain\Model\Character;
use App\Character\Domain\Model\CharacterId;
use App\Character\Domain\Model\Item;
use App\Character\Domain\Model\Slot;
use App\Character\Domain\Model\Stat;
use App\Shared\Domain\Model\UserId;
use App\Tests\Double\Character\ScriptedShop;
use App\Tests\Double\Shared\SequenceRandomIntProvider;
use PHPUnit\Framework\TestCase;

final class CharacterItemsTest extends TestCase
{
    private const NOW = '2026-12-02 12:00:00';

    public function testStartsWithoutItemsAndWithAnEmptyShop(): void
    {
        $character = self::character();

        self::assertSame([], $character->backpack()->items());
        self::assertSame([], $character->equippedItems());
        self::assertSame([], $character->shopOffer()->tiles());
    }

    public function testStocksTheShopForItsLevelOnlyWhenStale(): void
    {
        $character = self::character();
        $character->gainExperience(100);

        ScriptedShop::stock($character, self::now());
        $offer = $character->shopOffer();
        $character->restockShopIfStale(self::now(), SequenceRandomIntProvider::always(1));

        self::assertSame($offer, $character->shopOffer());
        self::assertSame(2, $character->shopOffer()->item(ScriptedShop::GLOVES)->level);
    }

    public function testRestocksAfterALevelUp(): void
    {
        $character = self::stocked();
        $character->gainExperience(100);

        $character->restockShopIfStale(self::now(), ScriptedShop::random());

        self::assertSame('2-1', $character->shopOffer()->tiles()[0]?->id);
        self::assertSame(2, $character->shopOffer()->item('2-1')->level);
    }

    public function testRerollingCostsAGoldToothAndBringsNewStock(): void
    {
        $character = self::stocked();

        $character->rerollShop(self::now(), ScriptedShop::random());

        self::assertSame(9, $character->wallet()->goldTeeth());
        self::assertSame('2-1', $character->shopOffer()->tiles()[0]?->id);
    }

    public function testRefusesARerollWithoutGoldTeeth(): void
    {
        $character = self::stocked();
        for ($reroll = 0; $reroll < 10; ++$reroll) {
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

    public function testRefusesAPurchaseIntoAFullBackpackWithoutTakingOnions(): void
    {
        $character = self::withFullBackpack();
        $onions = $character->wallet()->onions();

        try {
            $character->buy('4-5');
            self::fail('Expected a full backpack.');
        } catch (BackpackFull) {
        }

        self::assertSame($onions, $character->wallet()->onions());
    }

    public function testEquippingSwapsTheWornItemBackIntoTheBackpack(): void
    {
        $character = self::stocked();
        $character->buy(ScriptedShop::GLOVES);
        $character->buy(ScriptedShop::RARE_GLOVES);
        $character->buy(ScriptedShop::SHOES);

        $character->equip(ScriptedShop::GLOVES);
        $character->equip(ScriptedShop::RARE_GLOVES);

        self::assertSame(ScriptedShop::RARE_GLOVES, $character->equipment()->itemIn(Slot::Gloves)?->id);
        self::assertSame([ScriptedShop::SHOES, ScriptedShop::GLOVES], self::ids($character->backpack()->items()));
    }

    public function testEquipsAnItemOfAnyLevel(): void
    {
        $character = self::character();
        $character->gainExperience(1000);
        ScriptedShop::stock($character, self::now());
        $character->earnOnions(1000);
        $character->buy(ScriptedShop::MASTER_GLOVES);

        $character->equip(ScriptedShop::MASTER_GLOVES);

        self::assertSame(5, $character->equipment()->itemIn(Slot::Gloves)?->level);
    }

    public function testRefusesAnItemThatIsNotInTheBackpack(): void
    {
        $this->expectException(ItemNotInBackpack::class);

        self::stocked()->equip(ScriptedShop::GLOVES);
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
        $character->equip(ScriptedShop::SHORTS);
        $character->buy('4-5');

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

    private static function wearing(string ...$itemIds): Character
    {
        $character = self::stocked();
        foreach ($itemIds as $itemId) {
            $character->buy($itemId);
            $character->equip($itemId);
        }

        return $character;
    }

    private static function withFullBackpack(): Character
    {
        $character = self::character();
        $character->earnOnions(1000);
        for ($serial = 1; $serial <= Backpack::CAPACITY / 4; ++$serial) {
            $character->rerollShop(self::now(), ScriptedShop::random());
            foreach ([1, 2, 3, 4] as $tile) {
                $character->buy(\sprintf('%d-%d', $serial, $tile));
            }
        }

        return $character;
    }

    private static function stocked(): Character
    {
        $character = self::character();
        ScriptedShop::stock($character, self::now());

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
     * @param list<Item> $items
     *
     * @return list<string>
     */
    private static function ids(array $items): array
    {
        return array_map(static fn (Item $item): string => $item->id, $items);
    }
}
