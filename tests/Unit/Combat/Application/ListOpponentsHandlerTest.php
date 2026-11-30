<?php

declare(strict_types=1);

namespace App\Tests\Unit\Combat\Application;

use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Domain\Model\Appearance;
use App\Character\Domain\Model\Character;
use App\Character\Domain\Model\CharacterId;
use App\Combat\Application\Query\ListOpponents\ListOpponentsHandler;
use App\Combat\Application\Query\ListOpponents\ListOpponentsQuery;
use App\Combat\Application\Query\ListOpponents\OpponentView;
use App\Shared\Domain\Model\UserId;
use App\Tests\Double\Character\InMemoryCharacterRepository;
use App\Tests\Double\Character\InMemoryPlayerNicks;
use App\Tests\Double\Combat\SequenceRandomIntProvider;
use PHPUnit\Framework\TestCase;

final class ListOpponentsHandlerTest extends TestCase
{
    private const PLAYER_USER = '01a1a31d-3df0-7194-80d3-f04533ff0000';
    private const NOW = '2026-11-30 12:00:00';

    private InMemoryCharacterRepository $characters;

    /** @var array<string, string> */
    private array $nicks = [];

    protected function setUp(): void
    {
        $this->characters = new InMemoryCharacterRepository();
        $this->addPlayer(self::PLAYER_USER, 'Cebulak', 0);
    }

    public function testListsFiveOtherPlayersClosestInLevelAndNeverTheAsker(): void
    {
        foreach ([0, 100, 300, 600, 1000, 1500, 2100] as $index => $experience) {
            $this->addPlayer(\sprintf('01a1a31d-3df0-7194-80d3-f04533ff000%d', $index + 1), 'Rywal '.($index + 1), $experience);
        }

        $opponents = $this->handler()(new ListOpponentsQuery(self::PLAYER_USER));

        self::assertSame([1, 2, 3, 4, 5], array_map(static fn (OpponentView $opponent): int => $opponent->level, $opponents));
        self::assertNotContains('Cebulak', array_map(static fn (OpponentView $opponent): string => $opponent->nick, $opponents));
    }

    public function testDescribesEachOpponentForTheFrontend(): void
    {
        $this->addPlayer('01a1a31d-3df0-7194-80d3-f04533ff0001', 'Rywal', 0)->changeMedals(12);

        [$opponent] = $this->handler()(new ListOpponentsQuery(self::PLAYER_USER));

        self::assertSame('Rywal', $opponent->nick);
        self::assertSame(1, $opponent->level);
        self::assertSame(12, $opponent->medals);
        self::assertSame(15, $opponent->maxHp);
        self::assertSame(['strength' => 1, 'endurance' => 1, 'technique' => 1, 'charisma' => 1], $opponent->stats);
        self::assertSame(['face' => 1, 'hair' => 2, 'beard' => 3, 'skin' => 4, 'tattoo' => 5], $opponent->look);
    }

    public function testReturnsAnEmptyListWhenNobodyElsePlays(): void
    {
        self::assertSame([], $this->handler()(new ListOpponentsQuery(self::PLAYER_USER)));
    }

    public function testFailsWithoutOwnCharacter(): void
    {
        $this->expectException(CharacterNotFound::class);

        $this->handler()(new ListOpponentsQuery('01a1a31d-3df0-7194-80d3-f04533ffffff'));
    }

    private function addPlayer(string $userId, string $nick, int $experience): Character
    {
        $character = Character::create(
            CharacterId::fromString(str_replace('01a1a31d-3df0-7194', '01a1a3a0-0000-7000', $userId)),
            UserId::fromString($userId),
            new Appearance(1, 2, 3, 4, 5),
            new \DateTimeImmutable(self::NOW),
        );
        if ($experience > 0) {
            $character->gainExperience($experience);
        }
        $this->characters->save($character);
        $this->nicks[$userId] = $nick;

        return $character;
    }

    private function handler(): ListOpponentsHandler
    {
        return new ListOpponentsHandler($this->characters, new InMemoryPlayerNicks($this->nicks), SequenceRandomIntProvider::always(0));
    }
}
