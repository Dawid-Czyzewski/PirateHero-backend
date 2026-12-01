<?php

declare(strict_types=1);

namespace App\Tests\Unit\Character\Domain\Model;

use App\Character\Domain\Exception\BackpackFull;
use App\Character\Domain\Exception\InsufficientOnions;
use App\Character\Domain\Exception\ItemNotInBackpack;
use App\Character\Domain\Exception\LevelTooLow;
use App\Character\Domain\Exception\SlotEmpty;
use App\Character\Domain\Model\Appearance;
use App\Character\Domain\Model\Backpack;
use App\Character\Domain\Model\Character;
use App\Character\Domain\Model\CharacterId;
use App\Character\Domain\Model\ItemCatalog;
use App\Character\Domain\Model\Slot;
use App\Character\Domain\Model\Stat;
use App\Shared\Domain\Model\UserId;
use PHPUnit\Framework\TestCase;

final class CharacterItemsTest extends TestCase
{
    public function testStartsWithoutAnyItems(): void
    {
        $character = self::character();

        self::assertSame([], $character->backpack()->itemIds());
        self::assertSame([], $character->equippedItems());
    }

    public function testBuyingPaysOnionsAndPutsTheItemInTheBackpack(): void
    {
        $character = self::character();

        $character->buy(ItemCatalog::find('gloves-1'));

        self::assertSame(60, $character->wallet()->onions());
        self::assertSame(['gloves-1'], $character->backpack()->itemIds());
    }

    public function testRefusesAPurchaseWithoutEnoughOnionsAndKeepsEverything(): void
    {
        $character = self::character();

        try {
            $character->buy(ItemCatalog::find('gloves-2'));
            self::fail('Expected the purchase to be refused.');
        } catch (InsufficientOnions $e) {
            self::assertSame([200, 100], [$e->price, $e->available]);
        }

        self::assertSame(100, $character->wallet()->onions());
        self::assertSame([], $character->backpack()->itemIds());
    }

    public function testRefusesAPurchaseIntoAFullBackpackWithoutTakingOnions(): void
    {
        $character = self::character();
        $character->earnOnions(Backpack::CAPACITY * 40);
        for ($bought = 0; $bought < Backpack::CAPACITY; ++$bought) {
            $character->buy(ItemCatalog::find('gloves-1'));
        }

        try {
            $character->buy(ItemCatalog::find('gloves-1'));
            self::fail('Expected a full backpack.');
        } catch (BackpackFull) {
        }

        self::assertSame(100, $character->wallet()->onions());
    }

    public function testEquippingSwapsTheWornItemBackIntoTheBackpack(): void
    {
        $character = self::character();
        $character->earnOnions(100);
        $character->buy(ItemCatalog::find('gloves-1'));
        $character->buy(ItemCatalog::find('gloves-1'));
        $character->buy(ItemCatalog::find('shoes-1'));

        $character->equip(ItemCatalog::find('gloves-1'));
        $character->equip(ItemCatalog::find('gloves-1'));

        self::assertSame('gloves-1', $character->equipment()->itemIn(Slot::Gloves));
        self::assertSame(['shoes-1', 'gloves-1'], $character->backpack()->itemIds());
    }

    public function testRefusesAnItemAboveTheCharacterLevel(): void
    {
        $character = self::character();
        $character->earnOnions(100);
        $character->buy(ItemCatalog::find('gloves-2'));

        try {
            $character->equip(ItemCatalog::find('gloves-2'));
            self::fail('Expected the level to be too low.');
        } catch (LevelTooLow $e) {
            self::assertSame([3, 1], [$e->required, $e->current]);
        }

        self::assertSame(['gloves-2'], $character->backpack()->itemIds());
    }

    public function testRefusesAnItemThatIsNotInTheBackpack(): void
    {
        $this->expectException(ItemNotInBackpack::class);

        self::character()->equip(ItemCatalog::find('gloves-1'));
    }

    public function testUnequippingReturnsTheItemToTheBackpack(): void
    {
        $character = self::wearing('shorts-1');

        $character->unequip(Slot::Shorts);

        self::assertNull($character->equipment()->itemIn(Slot::Shorts));
        self::assertSame(['shorts-1'], $character->backpack()->itemIds());
    }

    public function testRefusesToUnequipAnEmptySlot(): void
    {
        $this->expectException(SlotEmpty::class);

        self::character()->unequip(Slot::Accessory);
    }

    public function testRefusesToUnequipIntoAFullBackpack(): void
    {
        $character = self::wearing('shorts-1');
        $character->earnOnions(Backpack::CAPACITY * 40);
        for ($bought = 0; $bought < Backpack::CAPACITY; ++$bought) {
            $character->buy(ItemCatalog::find('gloves-1'));
        }

        try {
            $character->unequip(Slot::Shorts);
            self::fail('Expected a full backpack.');
        } catch (BackpackFull) {
        }

        self::assertSame('shorts-1', $character->equipment()->itemIn(Slot::Shorts));
    }

    public function testWornItemsRaiseEffectiveStatsAndHitPointsButNotBaseStats(): void
    {
        $character = self::wearing('gloves-1', 'shorts-1');
        $character->train(Stat::Endurance, new \DateTimeImmutable('2026-12-01 12:00:00'));

        self::assertSame(1, $character->stats()->strength());
        self::assertSame(2, $character->stats()->endurance());
        self::assertSame(2, $character->effectiveStats()->strength());
        self::assertSame(3, $character->effectiveStats()->endurance());
        self::assertSame(1, $character->effectiveStats()->technique());
        self::assertSame(3 * 10 + 1 * 5, $character->maxHp());
    }

    private static function wearing(string ...$itemIds): Character
    {
        $character = self::character();
        foreach ($itemIds as $itemId) {
            $character->buy(ItemCatalog::find($itemId));
            $character->equip(ItemCatalog::find($itemId));
        }

        return $character;
    }

    private static function character(): Character
    {
        return Character::create(
            CharacterId::fromString('01a1a3a0-0000-7000-8000-000000000001'),
            UserId::fromString('01a1a31d-3df0-7194-80d3-f04533ffb060'),
            new Appearance(0, 0, 0, 0, 0),
            new \DateTimeImmutable('2026-12-01 12:00:00'),
        );
    }
}
