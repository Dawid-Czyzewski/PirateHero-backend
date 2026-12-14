<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Character\Domain\Model\Character;
use App\Character\Domain\Repository\CharacterRepository;
use App\Character\Presentation\Api\State\ItemHttpErrors;
use App\Quest\Domain\Model\QuestLength;
use App\Quest\Domain\Model\QuestReward;
use App\Quest\Presentation\Api\Error\QuestHttpErrors;
use App\Shared\Domain\Model\UserId;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;

final class QuestBoardApiTest extends FunctionalTestCase
{
    use ClockSensitiveTrait;

    private const APPEARANCE = ['face' => 3, 'hair' => 1, 'beard' => 7, 'tattoo' => 0, 'skin' => 4];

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

    public function testBoardOffersThreeQuestsForTheLevelAndKeepsThem(): void
    {
        $token = $this->playerWithCharacter();

        $board = self::data($this->getJson('/api/me/quests', $token));

        self::assertResponseIsSuccessful();
        self::assertSame(['offers', 'active', 'categories', 'rerollCost', 'canReroll'], array_keys($board));
        self::assertCount(3, $board['offers']);
        self::assertSame(['short', 'medium', 'long'], array_column($board['offers'], 'length'));
        self::assertSame([120, 600, 1800], array_column($board['offers'], 'durationSeconds'));
        self::assertSame(['id', 'category', 'length', 'title', 'durationSeconds', 'reward'], array_keys($board['offers'][0]));
        self::assertSame(QuestReward::forLevel(1, QuestLength::Long)->toArray(), $board['offers'][2]['reward']);
        self::assertNull($board['active']);
        self::assertSame(['promotion', 'security', 'training', 'media'], $board['categories']);
        self::assertSame(1, $board['rerollCost']);
        self::assertTrue($board['canReroll']);

        self::assertSame($board, self::data($this->getJson('/api/me/quests', $token)));
    }

    public function testStartUsesTheServerClockAndCostsNoStaminaOrFightPoints(): void
    {
        $token = $this->playerWithCharacter();
        $offerId = $this->offerId($token, 1);

        $board = self::data($this->postJson('/api/me/quests/start', ['offerId' => $offerId], $token));

        self::assertResponseIsSuccessful();
        self::assertCount(3, $board['offers']);
        self::assertSame($offerId, $board['active']['id']);
        self::assertSame(600, $board['active']['remainingSeconds']);
        self::assertSame(600, strtotime($board['active']['endsAt']) - strtotime($board['active']['startedAt']));
        self::assertSame($this->clock->now()->getTimestamp(), strtotime($board['active']['startedAt']));
        self::assertFalse($board['active']['claimable']);
        self::assertFalse($board['canReroll']);

        $character = self::data($this->getJson('/api/me/character', $token));
        self::assertSame(100, $character['stamina']['current']);
        self::assertSame(10, $character['fightPoints']['current']);

        $this->clock->sleep(450);
        self::assertSame(150, self::data($this->getJson('/api/me/quests', $token))['active']['remainingSeconds']);
    }

    public function testOnlyOneQuestAtATime(): void
    {
        $token = $this->playerWithCharacter();
        [$first, $second] = array_column(self::data($this->getJson('/api/me/quests', $token))['offers'], 'id');
        $this->postJson('/api/me/quests/start', ['offerId' => $first], $token);

        $data = self::data($this->postJson('/api/me/quests/start', ['offerId' => $second], $token));

        self::assertResponseStatusCodeSame(409);
        self::assertSame(QuestHttpErrors::CODE_QUEST_ACTIVE, $data['code'] ?? null);
        self::assertSame(QuestHttpErrors::QUEST_ACTIVE, $data['detail'] ?? null);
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
        $this->postJson('/api/me/quests/start', ['offerId' => $this->offerId($token, 0)], $token);
        $this->clock->sleep(60);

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

    public function testClaimAwardsTheRewardAndRollsNewOffers(): void
    {
        $token = $this->playerWithCharacter();
        $offer = self::data($this->getJson('/api/me/quests', $token))['offers'][0];
        $this->postJson('/api/me/quests/start', ['offerId' => $offer['id']], $token);
        $this->clock->sleep(120);

        $claim = self::data($this->postJson('/api/me/quests/claim', [], $token));

        self::assertResponseIsSuccessful();
        self::assertSame($offer['reward'], $claim['reward']);
        self::assertSame(['before' => 1, 'after' => 1], $claim['level']);
        self::assertNull($claim['quests']['active']);
        self::assertCount(3, $claim['quests']['offers']);
        self::assertNotContains($offer['id'], array_column($claim['quests']['offers'], 'id'));

        $character = self::data($this->getJson('/api/me/character', $token));
        self::assertSame($offer['reward']['experience'], $character['experience']['current']);
        self::assertSame(100 + $offer['reward']['onions'], $character['wallet']['onions']);
    }

    public function testClaimCanLevelUpTheCharacter(): void
    {
        $token = $this->playerWithCharacter();
        $this->changeCharacter(static fn (Character $character) => $character->gainExperience(99));
        $this->postJson('/api/me/quests/start', ['offerId' => $this->offerId($token, 0)], $token);
        $this->clock->sleep(120);

        $claim = self::data($this->postJson('/api/me/quests/claim', [], $token));

        self::assertSame(['before' => 1, 'after' => 2], $claim['level']);
        self::assertSame(QuestReward::forLevel(2, QuestLength::Long)->toArray(), $claim['quests']['offers'][2]['reward']);
        self::assertSame(2, self::data($this->getJson('/api/me/character', $token))['level']);
    }

    public function testRewardsScaleWithLevel(): void
    {
        $token = $this->playerWithCharacter();
        $this->changeCharacter(static fn (Character $character) => $character->gainExperience(100 + 200 + 300 + 400));

        $offers = self::data($this->getJson('/api/me/quests', $token))['offers'];

        self::assertSame(QuestReward::forLevel(5, QuestLength::Short)->toArray(), $offers[0]['reward']);
        self::assertSame(QuestReward::forLevel(5, QuestLength::Long)->toArray(), $offers[2]['reward']);
        self::assertGreaterThan(QuestReward::forLevel(1, QuestLength::Long)->experience, $offers[2]['reward']['experience']);
    }

    public function testRerollCostsAGoldToothAndRollsNewOffers(): void
    {
        $token = $this->playerWithCharacter();
        $before = array_column(self::data($this->getJson('/api/me/quests', $token))['offers'], 'id');

        $board = self::data($this->postJson('/api/me/quests/reroll', [], $token));

        self::assertResponseIsSuccessful();
        self::assertCount(3, $board['offers']);
        self::assertSame([], array_intersect($before, array_column($board['offers'], 'id')));
        self::assertSame(9, self::data($this->getJson('/api/me/character', $token))['wallet']['goldTeeth']);
    }

    public function testRerollIsUnavailableDuringAQuest(): void
    {
        $token = $this->playerWithCharacter();
        $this->postJson('/api/me/quests/start', ['offerId' => $this->offerId($token, 0)], $token);

        $data = self::data($this->postJson('/api/me/quests/reroll', [], $token));

        self::assertResponseStatusCodeSame(409);
        self::assertSame(QuestHttpErrors::CODE_QUEST_ACTIVE, $data['code'] ?? null);
        self::assertSame(10, self::data($this->getJson('/api/me/character', $token))['wallet']['goldTeeth']);
    }

    public function testRerollNeedsAGoldTooth(): void
    {
        $token = $this->playerWithCharacter();
        $this->changeCharacter(static fn (Character $character) => $character->spendGoldTeeth(10));

        $data = self::data($this->postJson('/api/me/quests/reroll', [], $token));

        self::assertResponseStatusCodeSame(409);
        self::assertSame(QuestHttpErrors::CODE_NOT_ENOUGH_GOLD_TEETH, $data['code'] ?? null);
        self::assertSame(\sprintf(ItemHttpErrors::NOT_ENOUGH_GOLD_TEETH, 1, 0), $data['detail'] ?? null);
    }

    public function testQuestsAreDocumented(): void
    {
        $paths = self::data($this->client->request('GET', '/api/docs', ['headers' => ['Accept' => 'application/vnd.openapi+json']]))['paths'];

        foreach (['/api/me/quests', '/api/me/quests/start', '/api/me/quests/claim', '/api/me/quests/reroll'] as $path) {
            self::assertArrayHasKey($path, $paths);
        }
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
