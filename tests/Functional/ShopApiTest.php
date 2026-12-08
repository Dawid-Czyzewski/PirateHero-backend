<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Character\Domain\Model\Character;
use App\Character\Domain\Model\CharacterId;
use App\Character\Domain\Model\InventoryBalance;
use App\Character\Domain\Repository\CharacterRepository;
use App\Character\Presentation\Api\State\ItemHttpErrors;
use PHPUnit\Framework\Attributes\DataProvider;

final class ShopApiTest extends FunctionalTestCase
{
    private const APPEARANCE = ['face' => 3, 'hair' => 1, 'beard' => 7, 'tattoo' => 0, 'skin' => 4];
    private const EMPTY_EQUIPMENT = ['gloves' => null, 'shorts' => null, 'shoes' => null, 'accessory' => null];
    private const EMPTY_BACKPACK = [null, null, null, null, null, null];
    private const ITEM_KEYS = ['id', 'slot', 'tier', 'level', 'name', 'bonus', 'price', 'sellPrice'];

    public function testShopRequiresToken(): void
    {
        $this->getJson('/api/me/shop');

        self::assertResponseStatusCodeSame(401);
    }

    public function testShopWithoutCharacterIsNotFound(): void
    {
        $this->getJson('/api/me/shop', $this->tokenFor('player@example.com'));

        self::assertResponseStatusCodeSame(404);
    }

    public function testShopOffersNineItemsForThePlayerLevelThatStay(): void
    {
        $player = $this->playerWithCharacter();
        $this->changeCharacter($player['id'], static fn (Character $character) => $character->gainExperience(300));

        $shop = self::data($this->getJson('/api/me/shop', $player['token']));

        self::assertResponseStatusCodeSame(200);
        self::assertCount(InventoryBalance::SHOP_TILES, $shop['tiles']);
        self::assertSame(0, $shop['freeRerollInSeconds']);
        self::assertSame(1, $shop['rerollCost']);
        foreach ($shop['tiles'] as $tile) {
            self::assertSame(self::ITEM_KEYS, array_keys($tile));
            self::assertSame(3, $tile['level']);
            self::assertSame([15, 40, 100][$tile['tier'] - 1] * 3, $tile['price']);
            self::assertSame(max(1, intdiv($tile['price'], 4)), $tile['sellPrice']);
        }
        self::assertSame($shop['tiles'], self::data($this->getJson('/api/me/shop', $player['token']))['tiles']);
    }

    public function testNewCharacterHasNoItemsAndAStatBreakdown(): void
    {
        $data = self::data($this->getJson('/api/me/character', $this->playerWithCharacter()['token']));

        self::assertSame(self::EMPTY_EQUIPMENT, $data['equipment']);
        self::assertSame(self::EMPTY_BACKPACK, $data['backpack']);
        self::assertSame(['base' => 1, 'items' => 0, 'total' => 1], $data['stats']['strength']);
        self::assertArrayNotHasKey('bonuses', $data);
        self::assertArrayNotHasKey('effectiveStats', $data);
    }

    public function testPurchasePaysOnionsFillsTheBackpackAndEmptiesTheTile(): void
    {
        $player = $this->richPlayer();
        $tile = $this->firstTile($player['token']);

        $data = self::data($this->postJson('/api/me/shop/purchases', ['itemId' => $tile['id']], $player['token']));

        self::assertResponseStatusCodeSame(200);
        self::assertSame(1000 - $tile['price'], $data['wallet']['onions']);
        self::assertSame(self::backpackWith([0 => $tile]), $data['backpack']);
        self::assertNull(self::data($this->getJson('/api/me/shop', $player['token']))['tiles'][0]);
    }

    public function testPurchaseStraightIntoTheSlotSendsTheWornItemToTheBackpack(): void
    {
        $player = $this->richPlayer();
        [$first, $second] = $this->tilesOfOneSlot($player['token']);
        $this->postJson('/api/me/shop/purchases', ['itemId' => $first['id'], 'target' => self::slotTarget($first['slot'])], $player['token']);
        self::assertResponseStatusCodeSame(200);

        $data = self::data($this->postJson('/api/me/shop/purchases', ['itemId' => $second['id'], 'target' => self::slotTarget($second['slot'])], $player['token']));

        self::assertResponseStatusCodeSame(200);
        self::assertSame($second, $data['equipment'][$second['slot']]);
        self::assertSame(self::backpackWith([0 => $first]), $data['backpack']);
        $stat = $second['bonus']['stat'];
        self::assertSame(['base' => 1, 'items' => $second['bonus']['value'], 'total' => 1 + $second['bonus']['value']], $data['stats'][$stat]);
    }

    public function testPurchaseIntoAnotherSlotIsRejected(): void
    {
        $player = $this->richPlayer();
        $tile = $this->firstTile($player['token']);
        $otherSlot = 'gloves' === $tile['slot'] ? 'shoes' : 'gloves';

        $data = self::data($this->postJson('/api/me/shop/purchases', ['itemId' => $tile['id'], 'target' => self::slotTarget($otherSlot)], $player['token']));

        self::assertResponseStatusCodeSame(422);
        self::assertSame(ItemHttpErrors::SLOT_MISMATCH, $data['detail'] ?? null);
    }

    public function testPurchaseRequiresToken(): void
    {
        $this->postJson('/api/me/shop/purchases', ['itemId' => '1-1']);

        self::assertResponseStatusCodeSame(401);
    }

    public function testItemOutsideTheOfferIsNotFound(): void
    {
        $data = self::data($this->postJson('/api/me/shop/purchases', ['itemId' => '9-9'], $this->playerWithCharacter()['token']));

        self::assertResponseStatusCodeSame(404);
        self::assertSame(ItemHttpErrors::NOT_ON_OFFER, $data['detail'] ?? null);
    }

    public function testPurchaseWithoutEnoughOnionsIsConflict(): void
    {
        $player = $this->playerWithCharacter();
        $this->changeCharacter($player['id'], static fn (Character $character) => $character->gainExperience(4500));
        $tile = $this->firstTile($player['token']);

        $data = self::data($this->postJson('/api/me/shop/purchases', ['itemId' => $tile['id']], $player['token']));

        self::assertResponseStatusCodeSame(409);
        self::assertSame(\sprintf(ItemHttpErrors::NOT_ENOUGH_ONIONS, $tile['price'], 100), $data['detail'] ?? null);
    }

    public function testPurchaseIntoAFullBackpackIsConflict(): void
    {
        $player = $this->richPlayer();
        $this->fillBackpack($player);

        $data = self::data($this->postJson('/api/me/shop/purchases', ['itemId' => $this->firstTile($player['token'])['id']], $player['token']));

        self::assertResponseStatusCodeSame(409);
        self::assertSame(\sprintf(ItemHttpErrors::BACKPACK_FULL, InventoryBalance::BACKPACK_CAPACITY), $data['detail'] ?? null);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidPurchaseBodies(): iterable
    {
        yield 'missing item' => [[]];
        yield 'blank item' => [['itemId' => '']];
        yield 'number instead of id' => [['itemId' => 5]];
        yield 'unknown slot' => [['itemId' => '1-1', 'target' => ['type' => 'slot', 'slot' => 'hat']]];
        yield 'target as text' => [['itemId' => '1-1', 'target' => 'gloves']];
        yield 'unknown target type' => [['itemId' => '1-1', 'target' => ['type' => 'shop']]];
        yield 'place past the backpack' => [['itemId' => '1-1', 'target' => ['type' => 'backpack', 'index' => 6]]];
        yield 'negative place' => [['itemId' => '1-1', 'target' => ['type' => 'backpack', 'index' => -1]]];
        yield 'text place' => [['itemId' => '1-1', 'target' => ['type' => 'backpack', 'index' => '2']]];
    }

    /**
     * @param array<string, mixed> $body
     */
    #[DataProvider('invalidPurchaseBodies')]
    public function testPurchaseRejectsInvalidBody(array $body): void
    {
        $this->postJson('/api/me/shop/purchases', $body, $this->playerWithCharacter()['token']);

        self::assertResponseStatusCodeSame(422);
    }

    public function testFirstRerollIsFreeAndTheNextCostsAGoldTooth(): void
    {
        $token = $this->playerWithCharacter()['token'];
        $before = $this->firstTile($token);

        $free = self::data($this->postJson('/api/me/shop/reroll', [], $token));
        self::assertResponseStatusCodeSame(200);
        self::assertSame(10, self::data($this->getJson('/api/me/character', $token))['wallet']['goldTeeth']);
        $paid = self::data($this->postJson('/api/me/shop/reroll', [], $token));

        self::assertCount(InventoryBalance::SHOP_TILES, $free['tiles']);
        self::assertNotSame($before['id'], $free['tiles'][0]['id']);
        self::assertGreaterThan(24 * 3600 - 60, $free['freeRerollInSeconds']);
        self::assertGreaterThan(24 * 3600 - 60, $paid['freeRerollInSeconds']);
        self::assertSame(9, self::data($this->getJson('/api/me/character', $token))['wallet']['goldTeeth']);
    }

    public function testRerollWithoutGoldTeethIsConflict(): void
    {
        $player = $this->playerWithCharacter();
        for ($reroll = 0; $reroll <= 10; ++$reroll) {
            $this->postJson('/api/me/shop/reroll', [], $player['token']);
        }

        $data = self::data($this->postJson('/api/me/shop/reroll', [], $player['token']));

        self::assertResponseStatusCodeSame(409);
        self::assertSame(\sprintf(ItemHttpErrors::NOT_ENOUGH_GOLD_TEETH, 1, 0), $data['detail'] ?? null);
    }

    public function testSellsABackpackItemForAQuarterOfItsPrice(): void
    {
        $player = $this->richPlayer();
        $tile = $this->firstTile($player['token']);
        $this->postJson('/api/me/shop/purchases', ['itemId' => $tile['id']], $player['token']);

        $data = self::data($this->postJson('/api/me/inventory/sales', ['source' => ['type' => 'backpack', 'index' => 0]], $player['token']));

        self::assertResponseStatusCodeSame(200);
        self::assertSame($tile['sellPrice'], $data['earned']);
        self::assertSame(1000 - $tile['price'] + $tile['sellPrice'], $data['character']['wallet']['onions']);
        self::assertSame(self::EMPTY_BACKPACK, $data['character']['backpack']);
    }

    public function testSellsAWornItemAndRecountsTheStats(): void
    {
        $player = $this->richPlayer();
        $tile = $this->firstTile($player['token']);
        $this->postJson('/api/me/shop/purchases', ['itemId' => $tile['id'], 'target' => self::slotTarget($tile['slot'])], $player['token']);

        $data = self::data($this->postJson('/api/me/inventory/sales', ['source' => ['type' => 'slot', 'slot' => $tile['slot']]], $player['token']));

        self::assertResponseStatusCodeSame(200);
        self::assertSame($tile['sellPrice'], $data['earned']);
        self::assertSame(self::EMPTY_EQUIPMENT, $data['character']['equipment']);
        self::assertSame(['base' => 1, 'items' => 0, 'total' => 1], $data['character']['stats'][$tile['bonus']['stat']]);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function emptySources(): iterable
    {
        yield 'empty backpack place' => [['type' => 'backpack', 'index' => 3], ItemHttpErrors::EMPTY_BACKPACK_PLACE];
        yield 'empty slot' => [['type' => 'slot', 'slot' => 'shoes'], ItemHttpErrors::EMPTY_SLOT];
    }

    /**
     * @param array<string, mixed> $source
     */
    #[DataProvider('emptySources')]
    public function testSellingFromAnEmptyPlaceIsNotFound(array $source, string $message): void
    {
        $data = self::data($this->postJson('/api/me/inventory/sales', ['source' => $source], $this->playerWithCharacter()['token']));

        self::assertResponseStatusCodeSame(404);
        self::assertSame($message, $data['detail'] ?? null);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidSaleBodies(): iterable
    {
        yield 'missing source' => [[]];
        yield 'unknown type' => [['source' => ['type' => 'shop', 'index' => 0]]];
        yield 'negative index' => [['source' => ['type' => 'backpack', 'index' => -1]]];
        yield 'index past the backpack' => [['source' => ['type' => 'backpack', 'index' => 6]]];
        yield 'text index' => [['source' => ['type' => 'backpack', 'index' => '0']]];
        yield 'unknown slot' => [['source' => ['type' => 'slot', 'slot' => 'hat']]];
        yield 'source as text' => [['source' => 'backpack']];
    }

    /**
     * @param array<string, mixed> $body
     */
    #[DataProvider('invalidSaleBodies')]
    public function testSaleRejectsInvalidBody(array $body): void
    {
        $this->postJson('/api/me/inventory/sales', $body, $this->playerWithCharacter()['token']);

        self::assertResponseStatusCodeSame(422);
    }

    public function testSaleWithoutCharacterIsConflict(): void
    {
        $data = self::data($this->postJson('/api/me/inventory/sales', ['source' => ['type' => 'backpack', 'index' => 0]], $this->tokenFor('player@example.com')));

        self::assertResponseStatusCodeSame(409);
        self::assertSame(ItemHttpErrors::CREATE_CHARACTER_FIRST, $data['detail'] ?? null);
    }

    public function testSaleRequiresToken(): void
    {
        $this->postJson('/api/me/inventory/sales', ['source' => ['type' => 'backpack', 'index' => 0]]);

        self::assertResponseStatusCodeSame(401);
    }

    public function testEquippingRaisesTheStatsAndSwapsTheWornItem(): void
    {
        $player = $this->richPlayer();
        $tiles = $this->tilesOfOneSlot($player['token']);
        foreach ($tiles as $tile) {
            $this->postJson('/api/me/shop/purchases', ['itemId' => $tile['id']], $player['token']);
            self::assertResponseStatusCodeSame(200);
        }

        $this->postJson('/api/me/equipment/equip', ['backpackIndex' => 0], $player['token']);
        $data = self::data($this->postJson('/api/me/equipment/equip', ['backpackIndex' => 1], $player['token']));

        self::assertResponseStatusCodeSame(200);
        self::assertSame($tiles[1], $data['equipment'][$tiles[1]['slot']]);
        self::assertSame(self::backpackWith([1 => $tiles[0]]), $data['backpack']);
        self::assertSame($tiles[1]['bonus']['value'], $data['stats'][$tiles[1]['bonus']['stat']]['items']);
    }

    public function testEquippingAnItemNotInTheBackpackIsNotFound(): void
    {
        $data = self::data($this->postJson('/api/me/equipment/equip', ['backpackIndex' => 0], $this->playerWithCharacter()['token']));

        self::assertResponseStatusCodeSame(404);
        self::assertSame(ItemHttpErrors::EMPTY_BACKPACK_PLACE, $data['detail'] ?? null);
    }

    public function testEquipRequiresToken(): void
    {
        $this->postJson('/api/me/equipment/equip', ['backpackIndex' => 0]);

        self::assertResponseStatusCodeSame(401);
    }

    public function testUnequippingReturnsTheItemToTheBackpack(): void
    {
        $player = $this->richPlayer();
        $tile = $this->firstTile($player['token']);
        $this->postJson('/api/me/shop/purchases', ['itemId' => $tile['id'], 'target' => self::slotTarget($tile['slot'])], $player['token']);

        $data = self::data($this->postJson('/api/me/equipment/unequip', ['slot' => $tile['slot']], $player['token']));

        self::assertResponseStatusCodeSame(200);
        self::assertSame(self::EMPTY_EQUIPMENT, $data['equipment']);
        self::assertSame(self::backpackWith([0 => $tile]), $data['backpack']);
    }

    public function testUnequippingAnEmptySlotIsConflict(): void
    {
        $data = self::data($this->postJson('/api/me/equipment/unequip', ['slot' => 'shoes'], $this->playerWithCharacter()['token']));

        self::assertResponseStatusCodeSame(409);
        self::assertSame(ItemHttpErrors::EMPTY_SLOT, $data['detail'] ?? null);
    }

    public function testUnequipRejectsUnknownSlot(): void
    {
        $this->postJson('/api/me/equipment/unequip', ['slot' => 'hat'], $this->playerWithCharacter()['token']);

        self::assertResponseStatusCodeSame(422);
    }

    public function testItemEndpointsWithoutCharacterAreNotFound(): void
    {
        $token = $this->tokenFor('player@example.com');

        $this->postJson('/api/me/shop/purchases', ['itemId' => '1-1'], $token);
        self::assertResponseStatusCodeSame(404);
        $this->postJson('/api/me/shop/reroll', [], $token);
        self::assertResponseStatusCodeSame(404);
        $this->postJson('/api/me/equipment/equip', ['backpackIndex' => 0], $token);
        self::assertResponseStatusCodeSame(404);
        $this->postJson('/api/me/equipment/unequip', ['slot' => 'gloves'], $token);
        self::assertResponseStatusCodeSame(404);
        $this->postJson('/api/me/backpack/moves', ['from' => 0, 'to' => 1], $token);
        self::assertResponseStatusCodeSame(404);
    }

    public function testItemEndpointsAreDocumented(): void
    {
        $docs = self::data($this->client->request('GET', '/api/docs.jsonopenapi', ['headers' => ['Accept' => 'application/vnd.openapi+json']]));

        self::assertArrayHasKey('get', $docs['paths']['/api/me/shop'] ?? []);
        self::assertArrayHasKey('post', $docs['paths']['/api/me/shop/reroll'] ?? []);
        $expected = ['200', '401', '404', '409', '422'];
        foreach (['/api/me/shop/purchases', '/api/me/inventory/sales', '/api/me/equipment/equip', '/api/me/equipment/unequip'] as $path) {
            $responses = $docs['paths'][$path]['post']['responses'] ?? [];
            self::assertIsArray($responses);
            self::assertSame($expected, array_values(array_filter($expected, static fn (string $status): bool => \array_key_exists($status, $responses))), $path);
        }
        $moves = $docs['paths']['/api/me/backpack/moves']['post']['responses'] ?? [];
        self::assertIsArray($moves);
        self::assertSame(['200', '401', '404', '422'], array_values(array_filter(['200', '401', '404', '409', '422'], static fn (string $status): bool => \array_key_exists($status, $moves))));
    }

    public function testPurchaseLandsInTheChosenPlaceAndStaysThereAfterReload(): void
    {
        $player = $this->richPlayer();
        [$first, $second] = \array_slice(self::data($this->getJson('/api/me/shop', $player['token']))['tiles'], 0, 2);

        $this->buy($player, $first, ['type' => 'backpack', 'index' => 4]);
        $data = $this->buy($player, $second, ['type' => 'backpack']);

        self::assertSame(self::backpackWith([0 => $second, 4 => $first]), $data['backpack']);
        self::assertSame(self::backpackWith([0 => $second, 4 => $first]), self::data($this->getJson('/api/me/character', $player['token']))['backpack']);
    }

    public function testPurchaseIntoATakenPlaceIsConflictAndChangesNothing(): void
    {
        $player = $this->richPlayer();
        [$first, $second] = \array_slice(self::data($this->getJson('/api/me/shop', $player['token']))['tiles'], 0, 2);
        $this->buy($player, $first, ['type' => 'backpack', 'index' => 2]);

        $data = self::data($this->postJson('/api/me/shop/purchases', ['itemId' => $second['id'], 'target' => ['type' => 'backpack', 'index' => 2]], $player['token']));

        self::assertResponseStatusCodeSame(409);
        self::assertSame(ItemHttpErrors::BACKPACK_PLACE_TAKEN, $data['detail'] ?? null);
        $character = self::data($this->getJson('/api/me/character', $player['token']));
        self::assertSame(self::backpackWith([2 => $first]), $character['backpack']);
        self::assertSame(1000 - $first['price'], $character['wallet']['onions']);
    }

    public function testEquippingSendsTheWornItemBackToTheSamePlace(): void
    {
        $player = $this->richPlayer();
        [$worn, $waiting] = $this->tilesOfOneSlot($player['token']);
        $this->buy($player, $worn, self::slotTarget($worn['slot']));
        $this->buy($player, $waiting, ['type' => 'backpack', 'index' => 3]);

        $data = self::data($this->postJson('/api/me/equipment/equip', ['backpackIndex' => 3], $player['token']));

        self::assertResponseStatusCodeSame(200);
        self::assertSame($waiting, $data['equipment'][$waiting['slot']]);
        self::assertSame(self::backpackWith([3 => $worn]), $data['backpack']);
    }

    public function testUnequipsIntoTheChosenPlace(): void
    {
        $player = $this->richPlayer();
        $tile = $this->firstTile($player['token']);
        $this->buy($player, $tile, self::slotTarget($tile['slot']));

        $data = self::data($this->postJson('/api/me/equipment/unequip', ['slot' => $tile['slot'], 'backpackIndex' => 5], $player['token']));

        self::assertResponseStatusCodeSame(200);
        self::assertSame(self::EMPTY_EQUIPMENT, $data['equipment']);
        self::assertSame(self::backpackWith([5 => $tile]), self::data($this->getJson('/api/me/character', $player['token']))['backpack']);
    }

    public function testUnequippingOntoAnItemOfTheSameSlotSwapsThem(): void
    {
        $player = $this->richPlayer();
        [$worn, $waiting] = $this->tilesOfOneSlot($player['token']);
        $this->buy($player, $worn, self::slotTarget($worn['slot']));
        $this->buy($player, $waiting, ['type' => 'backpack', 'index' => 1]);

        $data = self::data($this->postJson('/api/me/equipment/unequip', ['slot' => $worn['slot'], 'backpackIndex' => 1], $player['token']));

        self::assertResponseStatusCodeSame(200);
        self::assertSame($waiting, $data['equipment'][$worn['slot']]);
        self::assertSame(self::backpackWith([1 => $worn]), $data['backpack']);
    }

    public function testUnequippingOntoAnItemOfAnotherSlotIsConflict(): void
    {
        $player = $this->richPlayer();
        [$worn, $other] = $this->tilesOfTwoSlots($player['token']);
        $this->buy($player, $worn, self::slotTarget($worn['slot']));
        $this->buy($player, $other, ['type' => 'backpack', 'index' => 1]);

        $data = self::data($this->postJson('/api/me/equipment/unequip', ['slot' => $worn['slot'], 'backpackIndex' => 1], $player['token']));

        self::assertResponseStatusCodeSame(409);
        self::assertSame(ItemHttpErrors::BACKPACK_PLACE_TAKEN, $data['detail'] ?? null);
        $character = self::data($this->getJson('/api/me/character', $player['token']));
        self::assertSame($worn, $character['equipment'][$worn['slot']]);
        self::assertSame(self::backpackWith([1 => $other]), $character['backpack']);
    }

    public function testMovesAnItemToAnEmptyPlaceAndSwapsWithATakenOne(): void
    {
        $player = $this->richPlayer();
        [$first, $second] = \array_slice(self::data($this->getJson('/api/me/shop', $player['token']))['tiles'], 0, 2);
        $this->buy($player, $first);
        $this->buy($player, $second);

        $moved = self::data($this->postJson('/api/me/backpack/moves', ['from' => 0, 'to' => 5], $player['token']));
        self::assertResponseStatusCodeSame(200);
        self::assertSame(self::backpackWith([1 => $second, 5 => $first]), $moved['backpack']);

        $swapped = self::data($this->postJson('/api/me/backpack/moves', ['from' => 1, 'to' => 5], $player['token']));
        self::assertResponseStatusCodeSame(200);
        self::assertSame(self::backpackWith([1 => $first, 5 => $second]), $swapped['backpack']);
        self::assertSame($swapped['backpack'], self::data($this->getJson('/api/me/character', $player['token']))['backpack']);
    }

    public function testMovingToTheSamePlaceChangesNothing(): void
    {
        $player = $this->richPlayer();
        $tile = $this->firstTile($player['token']);
        $this->buy($player, $tile, ['type' => 'backpack', 'index' => 2]);

        $data = self::data($this->postJson('/api/me/backpack/moves', ['from' => 2, 'to' => 2], $player['token']));

        self::assertResponseStatusCodeSame(200);
        self::assertSame(self::backpackWith([2 => $tile]), $data['backpack']);
    }

    public function testMovingFromAnEmptyPlaceIsNotFound(): void
    {
        $data = self::data($this->postJson('/api/me/backpack/moves', ['from' => 0, 'to' => 1], $this->playerWithCharacter()['token']));

        self::assertResponseStatusCodeSame(404);
        self::assertSame(ItemHttpErrors::EMPTY_BACKPACK_PLACE, $data['detail'] ?? null);
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function invalidPlaceBodies(): iterable
    {
        yield 'move without target' => ['/api/me/backpack/moves', ['from' => 0]];
        yield 'move past the backpack' => ['/api/me/backpack/moves', ['from' => 0, 'to' => 6]];
        yield 'move from a negative place' => ['/api/me/backpack/moves', ['from' => -1, 'to' => 0]];
        yield 'move with text places' => ['/api/me/backpack/moves', ['from' => '0', 'to' => '1']];
        yield 'equip without place' => ['/api/me/equipment/equip', []];
        yield 'equip past the backpack' => ['/api/me/equipment/equip', ['backpackIndex' => 6]];
        yield 'equip by item id' => ['/api/me/equipment/equip', ['itemId' => '1-1']];
        yield 'unequip past the backpack' => ['/api/me/equipment/unequip', ['slot' => 'gloves', 'backpackIndex' => 6]];
        yield 'unequip with text place' => ['/api/me/equipment/unequip', ['slot' => 'gloves', 'backpackIndex' => '1']];
    }

    /**
     * @param array<string, mixed> $body
     */
    #[DataProvider('invalidPlaceBodies')]
    public function testRejectsInvalidBackpackPlaces(string $uri, array $body): void
    {
        $this->postJson($uri, $body, $this->playerWithCharacter()['token']);

        self::assertResponseStatusCodeSame(422);
    }

    public function testMoveRequiresToken(): void
    {
        $this->postJson('/api/me/backpack/moves', ['from' => 0, 'to' => 1]);

        self::assertResponseStatusCodeSame(401);
    }

    public function testSellingFromABackpackPlaceKeepsTheOthersInPlace(): void
    {
        $player = $this->richPlayer();
        $tiles = \array_slice(self::data($this->getJson('/api/me/shop', $player['token']))['tiles'], 0, 3);
        foreach ($tiles as $tile) {
            $this->buy($player, $tile);
        }

        $data = self::data($this->postJson('/api/me/inventory/sales', ['source' => ['type' => 'backpack', 'index' => 1]], $player['token']));

        self::assertResponseStatusCodeSame(200);
        self::assertSame(self::backpackWith([0 => $tiles[0], 2 => $tiles[2]]), $data['character']['backpack']);
        $next = $this->firstFreeTile($player['token']);
        self::assertSame(self::backpackWith([0 => $tiles[0], 1 => $next, 2 => $tiles[2]]), $this->buy($player, $next)['backpack']);
    }

    /**
     * @return array{token: string, id: string}
     */
    private function playerWithCharacter(): array
    {
        $token = $this->tokenFor('player@example.com', 'Brawler');
        $created = self::data($this->postJson('/api/characters', self::APPEARANCE, $token));
        self::assertResponseStatusCodeSame(201);
        self::assertIsString($created['id'] ?? null);

        return ['token' => $token, 'id' => $created['id']];
    }

    /**
     * @return array{token: string, id: string}
     */
    private function richPlayer(): array
    {
        $player = $this->playerWithCharacter();
        $this->changeCharacter($player['id'], static fn (Character $character) => $character->earnOnions(900));

        return $player;
    }

    /**
     * @return array<string, mixed>
     */
    private function firstTile(string $token): array
    {
        $tile = self::data($this->getJson('/api/me/shop', $token))['tiles'][0] ?? null;
        self::assertIsArray($tile);

        return $tile;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function tilesOfOneSlot(string $token): array
    {
        $tiles = self::data($this->getJson('/api/me/shop', $token))['tiles'];
        foreach (array_count_values(array_column($tiles, 'slot')) as $slot => $count) {
            if ($count >= 2) {
                return \array_slice(array_values(array_filter($tiles, static fn (array $tile): bool => $tile['slot'] === $slot)), 0, 2);
            }
        }
        self::fail('Nine tiles always hold two items of one of the four slots.');
    }

    /**
     * @param array{token: string, id: string} $player
     */
    private function fillBackpack(array $player): void
    {
        foreach (self::data($this->getJson('/api/me/shop', $player['token']))['tiles'] as $index => $tile) {
            if ($index < InventoryBalance::BACKPACK_CAPACITY) {
                $this->postJson('/api/me/shop/purchases', ['itemId' => $tile['id']], $player['token']);
                self::assertResponseStatusCodeSame(200);
            }
        }
        $this->postJson('/api/me/shop/reroll', [], $player['token']);
    }

    /**
     * @param array{token: string, id: string} $player
     * @param array<string, mixed>             $tile
     * @param array<string, mixed>|null        $target
     *
     * @return array<string, mixed>
     */
    private function buy(array $player, array $tile, ?array $target = null): array
    {
        $body = null === $target ? ['itemId' => $tile['id']] : ['itemId' => $tile['id'], 'target' => $target];
        $data = self::data($this->postJson('/api/me/shop/purchases', $body, $player['token']));
        self::assertResponseStatusCodeSame(200);

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function firstFreeTile(string $token): array
    {
        $tiles = array_values(array_filter(self::data($this->getJson('/api/me/shop', $token))['tiles']));
        self::assertNotEmpty($tiles);

        return $tiles[0];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function tilesOfTwoSlots(string $token): array
    {
        $tiles = self::data($this->getJson('/api/me/shop', $token))['tiles'];
        foreach ($tiles as $tile) {
            if ($tile['slot'] !== $tiles[0]['slot']) {
                return [$tiles[0], $tile];
            }
        }
        self::fail('Nine tiles always hold items of at least two slots.');
    }

    /**
     * @return array{type: string, slot: string}
     */
    private static function slotTarget(string $slot): array
    {
        return ['type' => 'slot', 'slot' => $slot];
    }

    /**
     * @param array<int, array<string, mixed>> $items
     *
     * @return list<array<string, mixed>|null>
     */
    private static function backpackWith(array $items): array
    {
        return array_map(static fn (int $index): ?array => $items[$index] ?? null, range(0, InventoryBalance::BACKPACK_CAPACITY - 1));
    }

    /**
     * @param callable(Character): void $change
     */
    private function changeCharacter(string $characterId, callable $change): void
    {
        $characters = self::getContainer()->get(CharacterRepository::class);
        $character = $characters->ofId(CharacterId::fromString($characterId));
        self::assertNotNull($character);

        $change($character);
        $characters->save($character);
    }
}
