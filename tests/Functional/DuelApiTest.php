<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Combat\Presentation\Api\State\DuelProcessor;
use PHPUnit\Framework\Attributes\DataProvider;

final class DuelApiTest extends FunctionalTestCase
{
    private const APPEARANCE = ['face' => 3, 'hair' => 1, 'beard' => 7, 'tattoo' => 0, 'skin' => 4];

    public function testOpponentsRequireToken(): void
    {
        $this->getJson('/api/me/opponents');

        self::assertResponseStatusCodeSame(401);
    }

    public function testOpponentsRequireOwnCharacter(): void
    {
        $this->getJson('/api/me/opponents', $this->tokenFor('player@example.com'));

        self::assertResponseStatusCodeSame(404);
    }

    public function testListsOtherPlayersButNeverTheAsker(): void
    {
        $token = $this->playerWithCharacter('player@example.com', 'Brawler');
        $this->playerWithCharacter('rival@example.com', 'Rival');

        $opponents = array_values(self::data($this->getJson('/api/me/opponents', $token)));

        self::assertResponseIsSuccessful();
        self::assertCount(1, $opponents);
        self::assertSame('Rival', $opponents[0]['nick'] ?? null);
        self::assertSame(1, $opponents[0]['level'] ?? null);
        self::assertSame(0, $opponents[0]['medals'] ?? null);
        self::assertSame(15, $opponents[0]['maxHp'] ?? null);
        self::assertSame(['strength' => 1, 'endurance' => 1, 'technique' => 1, 'charisma' => 1], $opponents[0]['stats'] ?? null);
        self::assertSame(['face' => 3, 'hair' => 1, 'beard' => 7, 'skin' => 4, 'tattoo' => 0], $opponents[0]['look'] ?? null);
    }

    public function testListIsEmptyWithoutOtherPlayers(): void
    {
        self::assertSame([], self::data($this->getJson('/api/me/opponents', $this->playerWithCharacter('player@example.com', 'Brawler'))));
    }

    public function testDuelRequiresToken(): void
    {
        $this->postJson('/api/me/duels', ['opponentId' => '01a1a3a0-0000-7000-8000-000000000001']);

        self::assertResponseStatusCodeSame(401);
    }

    public function testDuelSavesTheOutcomeForBothPlayers(): void
    {
        $token = $this->playerWithCharacter('player@example.com', 'Brawler');
        $rivalToken = $this->playerWithCharacter('rival@example.com', 'Rival');
        $opponentId = $this->onlyOpponentId($token);

        $duel = self::data($this->postJson('/api/me/duels', ['opponentId' => $opponentId], $token));

        self::assertResponseIsSuccessful();
        self::assertSame('Brawler', $duel['attacker']['name']);
        self::assertSame($opponentId, $duel['defender']['id']);
        self::assertSame('Rival', $duel['defender']['fighter']['name']);
        self::assertContains($duel['winner'], ['attacker', 'defender']);
        self::assertSame(['number', 'striker', 'damage', 'attackerHp', 'defenderHp'], array_keys($duel['rounds'][0]));
        self::assertSame(1, $duel['fightPointCost']);

        $attacker = self::data($this->getJson('/api/me/character', $token));
        self::assertSame($duel['reward']['experience'], $attacker['experience']['current']);
        self::assertSame(100 + $duel['reward']['onions'], $attacker['wallet']['onions']);
        self::assertSame($duel['medals']['after'], $attacker['wallet']['medals']);
        self::assertSame('attacker' === $duel['winner'] ? 10 : 0, $attacker['wallet']['medals']);
        self::assertSame(9, $attacker['fightPoints']['current']);
        self::assertSame(0, self::data($this->getJson('/api/me/character', $rivalToken))['wallet']['medals']);
    }

    public function testFightsTheSameRivalAgainUntilFightPointsRunOut(): void
    {
        $token = $this->playerWithCharacter('player@example.com', 'Brawler');
        $this->playerWithCharacter('rival@example.com', 'Rival');
        $opponentId = $this->onlyOpponentId($token);

        for ($duel = 1; $duel <= 10; ++$duel) {
            $this->postJson('/api/me/duels', ['opponentId' => $opponentId], $token);
            self::assertResponseIsSuccessful();
        }

        $data = self::data($this->postJson('/api/me/duels', ['opponentId' => $opponentId], $token));

        self::assertResponseStatusCodeSame(409);
        self::assertSame(\sprintf(DuelProcessor::NOT_ENOUGH_FIGHT_POINTS, 1, 0), $data['detail'] ?? null);
    }

    public function testRefusesToDuelOneself(): void
    {
        $token = $this->playerWithCharacter('player@example.com', 'Brawler');
        $ownId = self::data($this->getJson('/api/me/character', $token))['id'];

        $data = self::data($this->postJson('/api/me/duels', ['opponentId' => $ownId], $token));

        self::assertResponseStatusCodeSame(422);
        self::assertSame(DuelProcessor::SELF_DUEL, $data['detail'] ?? null);
    }

    public function testUnknownOpponentIsNotFound(): void
    {
        $data = self::data($this->postJson('/api/me/duels', ['opponentId' => '01a1a3a0-0000-7000-8000-00000000ffff'], $this->playerWithCharacter('player@example.com', 'Brawler')));

        self::assertResponseStatusCodeSame(404);
        self::assertSame('Opponent not found.', $data['detail'] ?? null);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidBodies(): iterable
    {
        yield 'missing' => [[]];
        yield 'blank' => [['opponentId' => '']];
        yield 'not a uuid' => [['opponentId' => 'scythe']];
    }

    /**
     * @param array<string, mixed> $body
     */
    #[DataProvider('invalidBodies')]
    public function testRejectsInvalidOpponentId(array $body): void
    {
        $this->postJson('/api/me/duels', $body, $this->playerWithCharacter('player@example.com', 'Brawler'));

        self::assertResponseStatusCodeSame(422);
    }

    public function testNpcFightsAreGone(): void
    {
        $token = $this->playerWithCharacter('player@example.com', 'Brawler');

        $this->getJson('/api/npcs', $token);
        self::assertResponseStatusCodeSame(404);
        $this->postJson('/api/me/fights', ['npcId' => 'scythe'], $token);
        self::assertResponseStatusCodeSame(404);
    }

    public function testDuelsAreDocumented(): void
    {
        $paths = self::data($this->client->request('GET', '/api/docs', ['headers' => ['Accept' => 'application/vnd.openapi+json']]))['paths'];

        self::assertArrayHasKey('/api/me/opponents', $paths);
        self::assertArrayHasKey('/api/me/duels', $paths);
    }

    private function playerWithCharacter(string $email, string $nick): string
    {
        $token = $this->tokenFor($email, $nick);
        $this->postJson('/api/characters', self::APPEARANCE, $token);
        self::assertResponseStatusCodeSame(201);

        return $token;
    }

    private function onlyOpponentId(string $token): string
    {
        $opponents = array_values(self::data($this->getJson('/api/me/opponents', $token)));
        self::assertCount(1, $opponents);
        self::assertIsString($opponents[0]['id'] ?? null);

        return $opponents[0]['id'];
    }
}
