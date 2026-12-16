<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Character\Domain\Model\Character;
use App\Character\Domain\Model\InventoryBalance;
use App\Character\Domain\Model\Item;
use App\Character\Domain\Model\Slot;
use App\Character\Domain\Repository\CharacterRepository;
use App\Character\Presentation\Api\State\ItemHttpErrors;
use App\Quest\Domain\Model\QuestLength;
use App\Quest\Domain\Model\QuestProfile;
use App\Quest\Domain\Model\QuestReward;
use App\Quest\Presentation\Api\Error\QuestHttpErrors;
use App\Shared\Domain\Model\UserId;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;

final class QuestBoardApiTest extends FunctionalTestCase
{
    use ClockSensitiveTrait;

    private const APPEARANCE = ['face' => 3, 'hair' => 1, 'beard' => 7, 'tattoo' => 0, 'skin' => 4];

    private const EXPERIENCE = 0;
    private const ONIONS = 1;
    private const ITEM = 2;

    private ClockInterface $clock;

    protected function setUp(): void
    {
        $this->clock = self::mockTime('2026-12-13 12:00:00');
        parent::setUp();
    }

    public function testQuestsRequireToken(): void
    {
        $this->getJson('/api/me/quests');
        self::assertResponseStatusCodeSame(401);

        $this->postJson('/api/me/quests/start', ['offerId' => '1-1']);
        self::assertResponseStatusCodeSame(401);
    }

    public function testQuestsRequireOwnCharacter(): void
    {
        $data = self::data($this->getJson('/api/me/quests', $this->tokenFor('player@example.com')));

        self::assertResponseStatusCodeSame(404);
        self::assertSame(QuestHttpErrors::CODE_CHARACTER_NOT_FOUND, $data['code'] ?? null);
        self::assertSame(ItemHttpErrors::CREATE_CHARACTER_FIRST, $data['detail'] ?? null);
    }

    public function testBoardOffersThreeProfilesForTheLevelAndKeepsThem(): void
    {
        $token = $this->playerWithCharacter();

        $board = $this->board($token);

        self::assertResponseIsSuccessful();
        self::assertSame(['offers', 'active', 'energy', 'categories'], array_keys($board));
        self::assertSame(['experience', 'onions', 'item'], array_column($board['offers'], 'profile'));
        foreach ($board['offers'] as $index => $offer) {
            self::assertSame(['id', 'profile', 'category', 'length', 'title', 'description', 'durationSeconds', 'energyCost', 'xpReward', 'onionsReward', 'itemReward'], array_keys($offer));
            $length = QuestLength::from($offer['length']);
            $reward = QuestReward::forLevel(1, $length, QuestProfile::cases()[$index]);
            self::assertSame([$length->baseSeconds(), $length->energyCost(), $reward->experience, $reward->onions], [$offer['durationSeconds'], $offer['energyCost'], $offer['xpReward'], $offer['onionsReward']]);
            self::assertNotSame('', $offer['description']);
        }
        self::assertNull($board['offers'][self::EXPERIENCE]['itemReward']);
        self::assertNull($board['offers'][self::ONIONS]['itemReward']);
        self::assertSame(['id', 'slot', 'tier', 'level', 'name', 'bonus', 'price', 'sellPrice'], array_keys($board['offers'][self::ITEM]['itemReward']));
        self::assertSame(1, $board['offers'][self::ITEM]['itemReward']['level']);
        self::assertNull($board['active']);
        self::assertSame(['current' => 100, 'max' => 100, 'secondsToNextPoint' => null], $board['energy']);

        self::assertSame($board, $this->board($token));
    }

    public function testStartSpendsEnergyWhichRegeneratesWithTheServerClock(): void
    {
        $token = $this->playerWithCharacter();

        $board = $this->start($token, self::ITEM);

        self::assertResponseIsSuccessful();
        self::assertCount(3, $board['offers']);
        self::assertSame($board['offers'][self::ITEM]['id'], $board['active']['id']);
        self::assertSame(1800, $board['active']['remainingSeconds']);
        self::assertSame(1800, strtotime($board['active']['endsAt']) - strtotime($board['active']['startedAt']));
        self::assertSame($this->clock->now()->getTimestamp(), strtotime($board['active']['startedAt']));
        self::assertSame(3, $board['active']['speedUpCost']);
        self::assertFalse($board['active']['claimable']);
        self::assertSame(['current' => 80, 'max' => 100, 'secondsToNextPoint' => 300], $board['energy']);

        $character = self::data($this->getJson('/api/me/character', $token));
        self::assertSame(80, $character['questEnergy']['current']);
        self::assertSame(100, $character['stamina']['current']);
        self::assertSame(10, $character['fightPoints']['current']);

        $this->clock->sleep(700);
        $later = $this->board($token);
        self::assertSame(1100, $later['active']['remainingSeconds']);
        self::assertSame(2, $later['active']['speedUpCost']);
        self::assertSame(['current' => 82, 'max' => 100, 'secondsToNextPoint' => 200], $later['energy']);
    }

    public function testStartNeedsEnoughEnergy(): void
    {
        $token = $this->playerWithCharacter();
        $now = $this->clock->now();
        $this->changeCharacter(static fn (Character $character) => $character->spendQuestEnergy(81, $now));

        $data = $this->start($token, self::ITEM);

        self::assertResponseStatusCodeSame(409);
        self::assertSame(QuestHttpErrors::CODE_NOT_ENOUGH_QUEST_ENERGY, $data['code'] ?? null);
        self::assertSame(\sprintf(QuestHttpErrors::NOT_ENOUGH_QUEST_ENERGY, 20, 19), $data['detail'] ?? null);
        $board = $this->board($token);
        self::assertNull($board['active']);
        self::assertSame(19, $board['energy']['current']);
    }

    public function testOnlyOneQuestAtATime(): void
    {
        $token = $this->playerWithCharacter();
        $this->start($token, self::ITEM);

        $data = $this->start($token, self::EXPERIENCE);

        self::assertResponseStatusCodeSame(409);
        self::assertSame(QuestHttpErrors::CODE_QUEST_ACTIVE, $data['code'] ?? null);
        self::assertSame(QuestHttpErrors::QUEST_ACTIVE, $data['detail'] ?? null);
        self::assertSame(80, $this->board($token)['energy']['current']);
    }

    public function testUnknownOfferIsNotFound(): void
    {
        $data = self::data($this->postJson('/api/me/quests/start', ['offerId' => '99-1'], $this->playerWithCharacter()));

        self::assertResponseStatusCodeSame(404);
        self::assertSame(QuestHttpErrors::CODE_OFFER_NOT_FOUND, $data['code'] ?? null);
        self::assertSame(QuestHttpErrors::OFFER_NOT_FOUND, $data['detail'] ?? null);
    }

    public function testStartRequiresAnOfferId(): void
    {
        $this->postJson('/api/me/quests/start', [], $this->playerWithCharacter());

        self::assertResponseStatusCodeSame(422);
    }

    public function testClaimingTooEarlyIsRefused(): void
    {
        $token = $this->playerWithCharacter();
        $this->start($token, self::ITEM);
        $this->clock->sleep(1740);

        $data = self::data($this->postJson('/api/me/quests/claim', [], $token));

        self::assertResponseStatusCodeSame(409);
        self::assertSame(QuestHttpErrors::CODE_QUEST_IN_PROGRESS, $data['code'] ?? null);
        self::assertSame(\sprintf(QuestHttpErrors::QUEST_IN_PROGRESS, 60), $data['detail'] ?? null);
        self::assertSame(0, self::data($this->getJson('/api/me/character', $token))['experience']['current']);
    }

    public function testClaimingWithoutAQuestIsRefused(): void
    {
        $data = self::data($this->postJson('/api/me/quests/claim', [], $this->playerWithCharacter()));

        self::assertResponseStatusCodeSame(409);
        self::assertSame(QuestHttpErrors::CODE_NO_ACTIVE_QUEST, $data['code'] ?? null);
        self::assertSame(QuestHttpErrors::NO_ACTIVE_QUEST, $data['detail'] ?? null);
    }

    public function testClaimAwardsTheRewardWithTheItemAndRollsNewQuests(): void
    {
        $token = $this->playerWithCharacter();
        $this->changeCharacter(static function (Character $character): void {
            $character->receiveItem(Item::forLevel('owned', Slot::Shoes, 1, 1));
        });
        $offer = $this->start($token, self::ITEM)['active'];
        $this->clock->sleep(1800);

        $claim = self::data($this->postJson('/api/me/quests/claim', [], $token));

        self::assertResponseIsSuccessful();
        self::assertSame(['experience' => $offer['xpReward'], 'onions' => $offer['onionsReward'], 'item' => $offer['itemReward'], 'backpackIndex' => 1], $claim['reward']);
        self::assertSame(['before' => 1, 'after' => 1], $claim['level']);
        self::assertNull($claim['quests']['active']);
        self::assertCount(3, $claim['quests']['offers']);
        self::assertNotContains($offer['id'], array_column($claim['quests']['offers'], 'id'));

        $character = self::data($this->getJson('/api/me/character', $token));
        self::assertSame($offer['xpReward'], $character['experience']['current']);
        self::assertSame(100 + $offer['onionsReward'], $character['wallet']['onions']);
        self::assertSame($offer['itemReward'], $character['backpack'][1]);
    }

    public function testAFullBackpackKeepsTheQuestToClaim(): void
    {
        $token = $this->playerWithCharacter();
        $this->changeCharacter(static function (Character $character): void {
            for ($place = 0; $place < InventoryBalance::BACKPACK_CAPACITY; ++$place) {
                $character->receiveItem(Item::forLevel((string) $place, Slot::Shoes, 1, 1));
            }
        });
        $this->start($token, self::ITEM);
        $this->clock->sleep(1800);

        $data = self::data($this->postJson('/api/me/quests/claim', [], $token));

        self::assertResponseStatusCodeSame(409);
        self::assertSame(QuestHttpErrors::CODE_BACKPACK_FULL, $data['code'] ?? null);
        self::assertSame(\sprintf(ItemHttpErrors::BACKPACK_FULL, InventoryBalance::BACKPACK_CAPACITY), $data['detail'] ?? null);
        self::assertTrue($this->board($token)['active']['claimable']);

        $this->postJson('/api/me/inventory/sales', ['source' => ['type' => 'backpack', 'index' => 2]], $token);
        self::assertResponseIsSuccessful();
        self::assertSame(2, self::data($this->postJson('/api/me/quests/claim', [], $token))['reward']['backpackIndex']);
    }

    public function testClaimCanLevelUpTheCharacter(): void
    {
        $token = $this->playerWithCharacter();
        $this->changeCharacter(static fn (Character $character) => $character->gainExperience(99));
        $this->start($token, self::EXPERIENCE);
        $this->clock->sleep(1800);

        $claim = self::data($this->postJson('/api/me/quests/claim', [], $token));

        self::assertSame(['before' => 1, 'after' => 2], $claim['level']);
        self::assertSame(2, $claim['quests']['offers'][self::ITEM]['itemReward']['level']);
        self::assertSame(2, self::data($this->getJson('/api/me/character', $token))['level']);
    }

    public function testSpeedUpCostsGoldTeethAndFinishesTheQuest(): void
    {
        $token = $this->playerWithCharacter();
        $this->start($token, self::ITEM);
        $this->clock->sleep(600);

        $board = self::data($this->postJson('/api/me/quests/speedup', [], $token));

        self::assertResponseIsSuccessful();
        self::assertTrue($board['active']['claimable']);
        self::assertSame(0, $board['active']['speedUpCost']);
        self::assertSame(8, self::data($this->getJson('/api/me/character', $token))['wallet']['goldTeeth']);

        $again = self::data($this->postJson('/api/me/quests/speedup', [], $token));
        self::assertResponseStatusCodeSame(409);
        self::assertSame(QuestHttpErrors::CODE_QUEST_FINISHED, $again['code'] ?? null);
        self::assertSame(QuestHttpErrors::QUEST_FINISHED, $again['detail'] ?? null);

        $this->postJson('/api/me/quests/claim', [], $token);
        self::assertResponseIsSuccessful();
    }

    public function testSpeedUpNeedsAnActiveQuest(): void
    {
        $data = self::data($this->postJson('/api/me/quests/speedup', [], $this->playerWithCharacter()));

        self::assertResponseStatusCodeSame(409);
        self::assertSame(QuestHttpErrors::CODE_NO_ACTIVE_QUEST, $data['code'] ?? null);
    }

    public function testSpeedUpNeedsGoldTeeth(): void
    {
        $token = $this->playerWithCharacter();
        $this->changeCharacter(static fn (Character $character) => $character->spendGoldTeeth(9));
        $this->start($token, self::ITEM);

        $data = self::data($this->postJson('/api/me/quests/speedup', [], $token));

        self::assertResponseStatusCodeSame(409);
        self::assertSame(QuestHttpErrors::CODE_NOT_ENOUGH_GOLD_TEETH, $data['code'] ?? null);
        self::assertSame(\sprintf(ItemHttpErrors::NOT_ENOUGH_GOLD_TEETH, 3, 1), $data['detail'] ?? null);
        self::assertFalse($this->board($token)['active']['claimable']);
    }

    public function testRerollIsGone(): void
    {
        $this->postJson('/api/me/quests/reroll', [], $this->playerWithCharacter());

        self::assertResponseStatusCodeSame(404);
    }

    public function testQuestsAreDocumented(): void
    {
        $paths = self::data($this->client->request('GET', '/api/docs', ['headers' => ['Accept' => 'application/vnd.openapi+json']]))['paths'];

        foreach (['/api/me/quests', '/api/me/quests/start', '/api/me/quests/claim', '/api/me/quests/speedup'] as $path) {
            self::assertArrayHasKey($path, $paths);
        }
        self::assertArrayNotHasKey('/api/me/quests/reroll', $paths);
    }

    /**
     * @return array<string, mixed>
     */
    private function board(string $token): array
    {
        return self::data($this->getJson('/api/me/quests', $token));
    }

    /**
     * @return array<string, mixed>
     */
    private function start(string $token, int $index): array
    {
        return self::data($this->postJson('/api/me/quests/start', ['offerId' => $this->offerId($token, $index)], $token));
    }

    private function playerWithCharacter(): string
    {
        $token = $this->tokenFor('player@example.com', 'Brawler');
        $this->postJson('/api/characters', self::APPEARANCE, $token);
        self::assertResponseStatusCodeSame(201);

        return $token;
    }

    private function offerId(string $token, int $index): string
    {
        $id = self::data($this->getJson('/api/me/quests', $token))['offers'][$index]['id'] ?? null;
        self::assertIsString($id);

        return $id;
    }

    /**
     * @param callable(Character): void $change
     */
    private function changeCharacter(callable $change): void
    {
        $characters = static::getContainer()->get(CharacterRepository::class);
        self::assertInstanceOf(CharacterRepository::class, $characters);
        $user = $this->client->getContainer()->get('doctrine.dbal.default_connection')->fetchOne("SELECT id FROM users WHERE email = 'player@example.com'");
        self::assertIsString($user);
        $character = $characters->ofUserId(UserId::fromString($user));
        self::assertNotNull($character);
        $change($character);
        $characters->save($character);
    }
}
