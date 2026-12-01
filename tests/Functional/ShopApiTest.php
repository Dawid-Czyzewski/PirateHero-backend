<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Character\Domain\Model\Backpack;
use App\Character\Domain\Model\Character;
use App\Character\Domain\Model\CharacterId;
use App\Character\Domain\Model\ItemCatalog;
use App\Character\Domain\Repository\CharacterRepository;
use PHPUnit\Framework\Attributes\DataProvider;

final class ShopApiTest extends FunctionalTestCase
{
    private const APPEARANCE = ['face' => 3, 'hair' => 1, 'beard' => 7, 'tattoo' => 0, 'skin' => 4];
    private const EMPTY_EQUIPMENT = ['gloves' => null, 'shorts' => null, 'shoes' => null, 'accessory' => null];

    public function testShopRequiresToken(): void
    {
        $this->getJson('/api/shop');

        self::assertResponseStatusCodeSame(401);
    }

    public function testShopListsTwelveItemsWithPolishNames(): void
    {
        $items = array_values(self::data($this->getJson('/api/shop', $this->tokenFor('gracz@example.com'))));

        self::assertResponseStatusCodeSame(200);
        self::assertCount(12, $items);
        self::assertSame([
            'id' => 'gloves-1',
            'slot' => 'gloves',
            'tier' => 1,
            'name' => 'Bandaże bokserskie',
            'bonus' => ['stat' => 'strength', 'value' => 1],
            'requiredLevel' => 1,
            'price' => 40,
        ], $items[0]);
        self::assertSame(['accessory-3', 'Gruby łańcuch', 600, 6], [$items[11]['id'], $items[11]['name'], $items[11]['price'], $items[11]['requiredLevel']]);
    }

    public function testNewCharacterHasNoItems(): void
    {
        $data = self::data($this->getJson('/api/me/character', $this->playerWithCharacter()['token']));

        self::assertSame(self::EMPTY_EQUIPMENT, $data['equipment']);
        self::assertSame([], $data['backpack']);
        self::assertSame(['strength' => 0, 'endurance' => 0, 'technique' => 0, 'charisma' => 0], $data['bonuses']);
        self::assertSame($data['stats'], $data['effectiveStats']);
    }

    public function testPurchasePaysOnionsAndFillsTheBackpack(): void
    {
        $token = $this->playerWithCharacter()['token'];

        $data = self::data($this->postJson('/api/me/shop/purchases', ['itemId' => 'gloves-1'], $token));

        self::assertResponseStatusCodeSame(200);
        self::assertSame(60, $data['wallet']['onions']);
        self::assertSame(['gloves-1'], array_column($data['backpack'], 'id'));
        self::assertSame(self::EMPTY_EQUIPMENT, $data['equipment']);
        self::assertSame($data, self::data($this->getJson('/api/me/character', $token)));
    }

    public function testPurchaseRequiresToken(): void
    {
        $this->postJson('/api/me/shop/purchases', ['itemId' => 'gloves-1']);

        self::assertResponseStatusCodeSame(401);
    }

    public function testUnknownItemIsNotFound(): void
    {
        $data = self::data($this->postJson('/api/me/shop/purchases', ['itemId' => 'gloves-9'], $this->playerWithCharacter()['token']));

        self::assertResponseStatusCodeSame(404);
        self::assertSame('Nie ma takiego przedmiotu.', $data['detail'] ?? null);
    }

    public function testPurchaseWithoutEnoughOnionsIsConflict(): void
    {
        $token = $this->playerWithCharacter()['token'];

        $data = self::data($this->postJson('/api/me/shop/purchases', ['itemId' => 'shoes-3'], $token));

        self::assertResponseStatusCodeSame(409);
        self::assertSame('Za mało Cebulionów: potrzeba 600, masz 100.', $data['detail'] ?? null);
        self::assertSame(100, self::data($this->getJson('/api/me/character', $token))['wallet']['onions']);
    }

    public function testPurchaseIntoAFullBackpackIsConflict(): void
    {
        $player = $this->playerWithCharacter();
        $this->fillBackpack($player['id']);

        $data = self::data($this->postJson('/api/me/shop/purchases', ['itemId' => 'gloves-1'], $player['token']));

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

    public function testEquippingRaisesEffectiveStatsAndHitPoints(): void
    {
        $token = $this->playerWithCharacter()['token'];
        $this->postJson('/api/me/shop/purchases', ['itemId' => 'shorts-1'], $token);

        $data = self::data($this->postJson('/api/me/equipment/equip', ['itemId' => 'shorts-1'], $token));

        self::assertResponseStatusCodeSame(200);
        self::assertSame('shorts-1', $data['equipment']['shorts']['id'] ?? null);
        self::assertSame([], $data['backpack']);
        self::assertSame(1, $data['stats']['endurance']);
        self::assertSame(1, $data['bonuses']['endurance']);
        self::assertSame(2, $data['effectiveStats']['endurance']);
        self::assertSame(25, $data['maxHp']);
    }

    public function testEquippingSwapsTheWornItemIntoTheBackpack(): void
    {
        $token = $this->playerWithCharacter()['token'];
        $this->postJson('/api/me/shop/purchases', ['itemId' => 'gloves-1'], $token);
        $this->postJson('/api/me/shop/purchases', ['itemId' => 'gloves-1'], $token);
        $this->postJson('/api/me/equipment/equip', ['itemId' => 'gloves-1'], $token);

        $data = self::data($this->postJson('/api/me/equipment/equip', ['itemId' => 'gloves-1'], $token));

        self::assertSame('gloves-1', $data['equipment']['gloves']['id'] ?? null);
        self::assertSame(['gloves-1'], array_column($data['backpack'], 'id'));
    }

    public function testEquippingAnItemNotInTheBackpackIsNotFound(): void
    {
        $data = self::data($this->postJson('/api/me/equipment/equip', ['itemId' => 'gloves-1'], $this->playerWithCharacter()['token']));

        self::assertResponseStatusCodeSame(404);
        self::assertSame('Nie masz tego przedmiotu w plecaku.', $data['detail'] ?? null);
    }

    public function testEquippingAboveTheCharacterLevelIsConflict(): void
    {
        $player = $this->playerWithCharacter();
        $this->changeCharacter($player['id'], static fn (Character $character) => $character->earnOnions(200));
        $this->postJson('/api/me/shop/purchases', ['itemId' => 'gloves-2'], $player['token']);
        self::assertResponseStatusCodeSame(200);

        $data = self::data($this->postJson('/api/me/equipment/equip', ['itemId' => 'gloves-2'], $player['token']));

        self::assertResponseStatusCodeSame(409);
        self::assertSame('Ten przedmiot wymaga poziomu 3.', $data['detail'] ?? null);
    }

    public function testEquipRequiresToken(): void
    {
        $this->postJson('/api/me/equipment/equip', ['itemId' => 'gloves-1']);

        self::assertResponseStatusCodeSame(401);
    }

    public function testUnequippingReturnsTheItemToTheBackpack(): void
    {
        $token = $this->playerWithCharacter()['token'];
        $this->postJson('/api/me/shop/purchases', ['itemId' => 'accessory-1'], $token);
        $this->postJson('/api/me/equipment/equip', ['itemId' => 'accessory-1'], $token);

        $data = self::data($this->postJson('/api/me/equipment/unequip', ['slot' => 'accessory'], $token));

        self::assertResponseStatusCodeSame(200);
        self::assertSame(self::EMPTY_EQUIPMENT, $data['equipment']);
        self::assertSame(['accessory-1'], array_column($data['backpack'], 'id'));
        self::assertSame(1, $data['effectiveStats']['charisma']);
    }

    public function testUnequippingAnEmptySlotIsConflict(): void
    {
        $data = self::data($this->postJson('/api/me/equipment/unequip', ['slot' => 'shoes'], $this->playerWithCharacter()['token']));

        self::assertResponseStatusCodeSame(409);
        self::assertSame('W tym slocie nic nie masz.', $data['detail'] ?? null);
    }

    public function testUnequippingIntoAFullBackpackIsConflict(): void
    {
        $player = $this->playerWithCharacter();
        $this->postJson('/api/me/shop/purchases', ['itemId' => 'shoes-1'], $player['token']);
        $this->postJson('/api/me/equipment/equip', ['itemId' => 'shoes-1'], $player['token']);
        $this->fillBackpack($player['id']);

        $data = self::data($this->postJson('/api/me/equipment/unequip', ['slot' => 'shoes'], $player['token']));

        self::assertResponseStatusCodeSame(409);
        self::assertSame('Plecak jest pełny (16 przedmiotów).', $data['detail'] ?? null);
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

        $this->postJson('/api/me/shop/purchases', ['itemId' => 'gloves-1'], $token);
        self::assertResponseStatusCodeSame(404);
        $this->postJson('/api/me/equipment/equip', ['itemId' => 'gloves-1'], $token);
        self::assertResponseStatusCodeSame(404);
        $this->postJson('/api/me/equipment/unequip', ['slot' => 'gloves'], $token);
        self::assertResponseStatusCodeSame(404);
    }

    public function testItemEndpointsAreDocumented(): void
    {
        $docs = self::data($this->client->request('GET', '/api/docs.jsonopenapi', ['headers' => ['Accept' => 'application/vnd.openapi+json']]));

        self::assertArrayHasKey('get', $docs['paths']['/api/shop'] ?? []);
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

    private function fillBackpack(string $characterId): void
    {
        $this->changeCharacter($characterId, static function (Character $character): void {
            $character->earnOnions(Backpack::CAPACITY * 40);
            for ($bought = 0; $bought < Backpack::CAPACITY; ++$bought) {
                $character->buy(ItemCatalog::find('gloves-1'));
            }
        });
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
