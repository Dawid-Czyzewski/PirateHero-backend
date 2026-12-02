<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Character\Domain\Model\Backpack;
use App\Character\Domain\Model\Character;
use App\Character\Domain\Model\CharacterId;
use App\Character\Domain\Repository\CharacterRepository;
use PHPUnit\Framework\Attributes\DataProvider;

final class ShopApiTest extends FunctionalTestCase
{
    private const APPEARANCE = ['face' => 3, 'hair' => 1, 'beard' => 7, 'tattoo' => 0, 'skin' => 4];
    private const EMPTY_EQUIPMENT = ['gloves' => null, 'shorts' => null, 'shoes' => null, 'accessory' => null];

    public function testShopRequiresToken(): void
    {
        $this->getJson('/api/me/shop');

        self::assertResponseStatusCodeSame(401);
    }

    public function testShopWithoutCharacterIsNotFound(): void
    {
        $this->getJson('/api/me/shop', $this->tokenFor('gracz@example.com'));

        self::assertResponseStatusCodeSame(404);
    }

    public function testShopOffersSixItemsForThePlayerLevel(): void
    {
        $player = $this->playerWithCharacter();
        $this->changeCharacter($player['id'], static fn (Character $character) => $character->gainExperience(300));

        $shop = self::data($this->getJson('/api/me/shop', $player['token']));

        self::assertResponseStatusCodeSame(200);
        self::assertCount(6, $shop['tiles']);
        self::assertSame(4 * 3600, $shop['secondsToRestock']);
        self::assertSame(1, $shop['rerollCost']);
        foreach ($shop['tiles'] as $tile) {
            self::assertSame(['id', 'slot', 'tier', 'level', 'name', 'bonus', 'price'], array_keys($tile));
            self::assertSame(3, $tile['level']);
            self::assertSame([15, 40, 100][$tile['tier'] - 1] * 3, $tile['price']);
        }
        self::assertSame($shop['tiles'], self::data($this->getJson('/api/me/shop', $player['token']))['tiles']);
    }

    public function testNewCharacterHasNoItems(): void
    {
        $data = self::data($this->getJson('/api/me/character', $this->playerWithCharacter()['token']));

        self::assertSame(self::EMPTY_EQUIPMENT, $data['equipment']);
        self::assertSame([], $data['backpack']);
        self::assertSame(['strength' => 0, 'endurance' => 0, 'technique' => 0, 'charisma' => 0], $data['bonuses']);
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
        $this->changeCharacter($player['id'], static fn (Character $character) => $character->gainExperience(1000));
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
        self::assertSame('Plecak jest pełny (16 przedmiotów).', $data['detail'] ?? null);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidItemBodies(): iterable
    {
        yield 'missing item' => [[]];
        yield 'blank item' => [['itemId' => '']];
        yield 'number instead of id' => [['itemId' => 5]];
    }

    /**
     * @param array<string, mixed> $body
     */
    #[DataProvider('invalidItemBodies')]
    public function testPurchaseRejectsInvalidBody(array $body): void
    {
        $this->postJson('/api/me/shop/purchases', $body, $this->playerWithCharacter()['token']);

        self::assertResponseStatusCodeSame(422);
    }

    public function testRerollCostsAGoldToothAndBringsNewItems(): void
    {
        $token = $this->playerWithCharacter()['token'];
        $before = $this->firstTile($token);

        $shop = self::data($this->postJson('/api/me/shop/reroll', [], $token));

        self::assertResponseStatusCodeSame(200);
        self::assertCount(6, $shop['tiles']);
        self::assertNotSame($before['id'], $shop['tiles'][0]['id']);
        self::assertSame(9, self::data($this->getJson('/api/me/character', $token))['wallet']['goldTeeth']);
    }

    public function testRerollWithoutGoldTeethIsConflict(): void
    {
        $player = $this->playerWithCharacter();
        for ($reroll = 0; $reroll < 10; ++$reroll) {
            $this->postJson('/api/me/shop/reroll', [], $player['token']);
        }

        $data = self::data($this->postJson('/api/me/shop/reroll', [], $player['token']));

        self::assertResponseStatusCodeSame(409);
        self::assertSame('Za mało Złotych Zębów: potrzeba 1, masz 0.', $data['detail'] ?? null);
    }

    public function testEquippingRaisesEffectiveStatsAndSwapsTheWornItem(): void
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
        $stat = $tiles[1]['bonus']['stat'];
        self::assertSame($tiles[1]['bonus']['value'], $data['bonuses'][$stat]);
        self::assertSame($data['stats'][$stat] + $tiles[1]['bonus']['value'], $data['effectiveStats'][$stat]);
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
        $this->postJson('/api/me/shop/purchases', ['itemId' => $tile['id']], $player['token']);
        $this->postJson('/api/me/equipment/equip', ['itemId' => $tile['id']], $player['token']);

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

    public function testUnequipRequiresToken(): void
    {
        $this->postJson('/api/me/equipment/unequip', ['slot' => 'shoes']);

        self::assertResponseStatusCodeSame(401);
    }

    public function testItemEndpointsWithoutCharacterAreNotFound(): void
    {
        $token = $this->tokenFor('gracz@example.com');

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
        foreach (['/api/me/shop/purchases', '/api/me/equipment/equip', '/api/me/equipment/unequip'] as $path) {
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
        $token = $this->tokenFor('gracz@example.com', 'Cebulak');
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
        for ($reroll = 0; $reroll < 10; ++$reroll) {
            $tiles = self::data($this->getJson('/api/me/shop', $token))['tiles'];
            foreach (array_count_values(array_column($tiles, 'slot')) as $slot => $count) {
                if ($count >= 2) {
                    return \array_slice(array_values(array_filter($tiles, static fn (array $tile): bool => $tile['slot'] === $slot)), 0, 2);
                }
            }
            $this->postJson('/api/me/shop/reroll', [], $token);
        }
        self::fail('Expected two items of one slot after ten rerolls.');
    }

    /**
     * @param array{token: string, id: string} $player
     */
    private function fillBackpack(array $player): void
    {
        while (\count(self::data($this->getJson('/api/me/character', $player['token']))['backpack']) < Backpack::CAPACITY) {
            foreach (self::data($this->getJson('/api/me/shop', $player['token']))['tiles'] as $tile) {
                if (null !== $tile) {
                    $this->postJson('/api/me/shop/purchases', ['itemId' => $tile['id']], $player['token']);
                }
            }
            $this->changeCharacter($player['id'], static fn (Character $character) => $character->earnOnions(900));
            $this->postJson('/api/me/shop/reroll', [], $player['token']);
        }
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
