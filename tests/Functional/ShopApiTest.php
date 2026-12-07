<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Character\Domain\Model\Character;
use App\Character\Domain\Model\CharacterId;
use App\Character\Domain\Model\InventoryBalance;
use App\Character\Domain\Repository\CharacterRepository;
use PHPUnit\Framework\Attributes\DataProvider;

final class ShopApiTest extends FunctionalTestCase
{
    private const APPEARANCE = ['face' => 3, 'hair' => 1, 'beard' => 7, 'tattoo' => 0, 'skin' => 4];
    private const EMPTY_EQUIPMENT = ['gloves' => null, 'shorts' => null, 'shoes' => null, 'accessory' => null];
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
        self::assertSame([], $data['backpack']);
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
        self::assertSame([$tile], $data['backpack']);
        self::assertNull(self::data($this->getJson('/api/me/shop', $player['token']))['tiles'][0]);
    }

    public function testPurchaseStraightIntoTheSlotSendsTheWornItemToTheBackpack(): void
    {
        $player = $this->richPlayer();
        [$first, $second] = $this->tilesOfOneSlot($player['token']);
        $this->postJson('/api/me/shop/purchases', ['itemId' => $first['id'], 'target' => $first['slot']], $player['token']);
        self::assertResponseStatusCodeSame(200);

        $data = self::data($this->postJson('/api/me/shop/purchases', ['itemId' => $second['id'], 'target' => $second['slot']], $player['token']));

        self::assertResponseStatusCodeSame(200);
        self::assertSame($second, $data['equipment'][$second['slot']]);
        self::assertSame([$first], $data['backpack']);
        $stat = $second['bonus']['stat'];
        self::assertSame(['base' => 1, 'items' => $second['bonus']['value'], 'total' => 1 + $second['bonus']['value']], $data['stats'][$stat]);
    }

    public function testPurchaseIntoAnotherSlotIsRejected(): void
    {
        $player = $this->richPlayer();
        $tile = $this->firstTile($player['token']);
        $otherSlot = 'gloves' === $tile['slot'] ? 'shoes' : 'gloves';

        $data = self::data($this->postJson('/api/me/shop/purchases', ['itemId' => $tile['id'], 'target' => $otherSlot], $player['token']));

        self::assertResponseStatusCodeSame(422);
        self::assertSame('Ten przedmiot nie pasuje do tego slotu.', $data['detail'] ?? null);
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
        self::assertSame('Tego przedmiotu nie ma w ofercie sklepu.', $data['detail'] ?? null);
    }

    public function testPurchaseWithoutEnoughOnionsIsConflict(): void
    {
        $player = $this->playerWithCharacter();
        $this->changeCharacter($player['id'], static fn (Character $character) => $character->gainExperience(4500));
        $tile = $this->firstTile($player['token']);

        $data = self::data($this->postJson('/api/me/shop/purchases', ['itemId' => $tile['id']], $player['token']));

        self::assertResponseStatusCodeSame(409);
        self::assertSame(\sprintf('Za mało Cebulionów: potrzeba %d, masz 100.', $tile['price']), $data['detail'] ?? null);
    }

    public function testPurchaseIntoAFullBackpackIsConflict(): void
    {
        $player = $this->richPlayer();
        $this->fillBackpack($player);

        $data = self::data($this->postJson('/api/me/shop/purchases', ['itemId' => $this->firstTile($player['token'])['id']], $player['token']));

        self::assertResponseStatusCodeSame(409);
        self::assertSame('Plecak jest pełny (6 przedmiotów).', $data['detail'] ?? null);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidPurchaseBodies(): iterable
    {
        yield 'missing item' => [[]];
        yield 'blank item' => [['itemId' => '']];
        yield 'number instead of id' => [['itemId' => 5]];
        yield 'unknown target' => [['itemId' => '1-1', 'target' => 'hat']];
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
        self::assertSame('Za mało Złotych Zębów: potrzeba 1, masz 0.', $data['detail'] ?? null);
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
        self::assertSame([], $data['character']['backpack']);
    }

    public function testSellsAWornItemAndRecountsTheStats(): void
    {
        $player = $this->richPlayer();
        $tile = $this->firstTile($player['token']);
        $this->postJson('/api/me/shop/purchases', ['itemId' => $tile['id'], 'target' => $tile['slot']], $player['token']);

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
        yield 'empty backpack place' => [['type' => 'backpack', 'index' => 3], 'W tym miejscu plecaka nic nie ma.'];
        yield 'empty slot' => [['type' => 'slot', 'slot' => 'shoes'], 'W tym slocie nic nie masz.'];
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
        self::assertSame('Najpierw stwórz postać.', $data['detail'] ?? null);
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

        $this->postJson('/api/me/equipment/equip', ['itemId' => $tiles[0]['id']], $player['token']);
        $data = self::data($this->postJson('/api/me/equipment/equip', ['itemId' => $tiles[1]['id']], $player['token']));

        self::assertResponseStatusCodeSame(200);
        self::assertSame($tiles[1], $data['equipment'][$tiles[1]['slot']]);
        self::assertSame([$tiles[0]['id']], array_column($data['backpack'], 'id'));
        self::assertSame($tiles[1]['bonus']['value'], $data['stats'][$tiles[1]['bonus']['stat']]['items']);
    }

    public function testEquippingAnItemNotInTheBackpackIsNotFound(): void
    {
        $data = self::data($this->postJson('/api/me/equipment/equip', ['itemId' => '1-1'], $this->playerWithCharacter()['token']));

        self::assertResponseStatusCodeSame(404);
        self::assertSame('Nie masz tego przedmiotu w plecaku.', $data['detail'] ?? null);
    }

    public function testEquipRequiresToken(): void
    {
        $this->postJson('/api/me/equipment/equip', ['itemId' => '1-1']);

        self::assertResponseStatusCodeSame(401);
    }

    public function testUnequippingReturnsTheItemToTheBackpack(): void
    {
        $player = $this->richPlayer();
        $tile = $this->firstTile($player['token']);
        $this->postJson('/api/me/shop/purchases', ['itemId' => $tile['id'], 'target' => $tile['slot']], $player['token']);

        $data = self::data($this->postJson('/api/me/equipment/unequip', ['slot' => $tile['slot']], $player['token']));

        self::assertResponseStatusCodeSame(200);
        self::assertSame(self::EMPTY_EQUIPMENT, $data['equipment']);
        self::assertSame([$tile], $data['backpack']);
    }

    public function testUnequippingAnEmptySlotIsConflict(): void
    {
        $data = self::data($this->postJson('/api/me/equipment/unequip', ['slot' => 'shoes'], $this->playerWithCharacter()['token']));

        self::assertResponseStatusCodeSame(409);
        self::assertSame('W tym slocie nic nie masz.', $data['detail'] ?? null);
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
        $this->postJson('/api/me/equipment/equip', ['itemId' => '1-1'], $token);
        self::assertResponseStatusCodeSame(404);
        $this->postJson('/api/me/equipment/unequip', ['slot' => 'gloves'], $token);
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
    }

    /**
     * @return array{token: string, id: string}
     */
    private function playerWithCharacter(): array
    {
        $token = $this->tokenFor('player@example.com', 'Cebulak');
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
