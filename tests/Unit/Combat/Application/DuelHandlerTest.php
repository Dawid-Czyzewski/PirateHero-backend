<?php

declare(strict_types=1);

namespace App\Tests\Unit\Combat\Application;

use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Domain\Exception\InsufficientFightPoints;
use App\Character\Domain\Model\Appearance;
use App\Character\Domain\Model\Character;
use App\Character\Domain\Model\CharacterId;
use App\Character\Domain\Model\Stat;
use App\Combat\Application\Command\Duel\DuelCommand;
use App\Combat\Application\Command\Duel\DuelHandler;
use App\Combat\Domain\Exception\OpponentNotFound;
use App\Combat\Domain\Exception\SelfDuel;
use App\Combat\Domain\Service\FightEngine;
use App\Combat\Domain\Service\RewardPolicy;
use App\Shared\Domain\Model\UserId;
use App\Tests\Double\Character\InMemoryCharacterRepository;
use App\Tests\Double\Character\InMemoryPlayerNicks;
use App\Tests\Double\Character\ScriptedShop;
use App\Tests\Double\Combat\InMemoryDuelRepository;
use App\Tests\Double\Shared\SequenceRandomIntProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

final class DuelHandlerTest extends TestCase
{
    private const ATTACKER_USER = '01a1a31d-3df0-7194-80d3-f04533ffb060';
    private const DEFENDER_USER = '01a1a31d-3df0-7194-80d3-f04533ffb061';
    private const ATTACKER_ID = '01a1a3a0-0000-7000-8000-000000000001';
    private const DEFENDER_ID = '01a1a3a0-0000-7000-8000-000000000002';

    private InMemoryCharacterRepository $characters;
    private InMemoryDuelRepository $duels;
    private MockClock $clock;

    protected function setUp(): void
    {
        $this->characters = new InMemoryCharacterRepository();
        $this->duels = new InMemoryDuelRepository();
        $this->clock = new MockClock(new \DateTimeImmutable('2026-11-30 12:00:00'));
    }

    public function testWinnerGetsExperienceOnionsAndMedalsWhileTheDefenderLosesMedals(): void
    {
        $this->characters->save($this->character(self::ATTACKER_ID, self::ATTACKER_USER));
        $defender = $this->character(self::DEFENDER_ID, self::DEFENDER_USER);
        $defender->changeMedals(7);
        $this->characters->save($defender);

        $view = $this->handler()(new DuelCommand(self::ATTACKER_USER, self::DEFENDER_ID));

        self::assertSame('attacker', $view->result['winner']);
        self::assertTrue($view->result['knockout']);
        self::assertSame('Cebulak', $view->attacker['name']);
        self::assertSame(self::DEFENDER_ID, $view->defender['id']);
        self::assertSame('Rywal', $view->defender['fighter']['name']);
        self::assertSame(['experience' => 25, 'onions' => 15, 'medals' => 10], $view->reward);
        self::assertSame(['before' => 0, 'after' => 10], $view->medals);
        self::assertSame(1, $view->fightPointCost);

        $attacker = $this->saved(self::ATTACKER_USER);
        self::assertSame(25, $attacker->experience()->points());
        self::assertSame(115, $attacker->wallet()->onions());
        self::assertSame(10, $attacker->wallet()->medals());
        self::assertSame(9, $attacker->fightPoints()->current($this->clock->now()));
        self::assertSame(2, $this->saved(self::DEFENDER_USER)->wallet()->medals());

        [$duel] = $this->duels->all();
        self::assertSame(self::ATTACKER_ID, $duel->attackerId()->toString());
        self::assertSame(self::DEFENDER_ID, $duel->defenderId()->toString());
        self::assertTrue($duel->attackerWon());
        self::assertSame(10, $duel->attackerMedalsChange());
    }

    public function testLoserKeepsAQuarterOfTheExperienceAndMedalsNeverDropBelowZero(): void
    {
        $this->characters->save($this->character(self::ATTACKER_ID, self::ATTACKER_USER));
        $defender = $this->character(self::DEFENDER_ID, self::DEFENDER_USER);
        for ($i = 0; $i < 4; ++$i) {
            $defender->train(Stat::Strength, $this->clock->now());
        }
        $this->characters->save($defender);

        $view = $this->handler()(new DuelCommand(self::ATTACKER_USER, self::DEFENDER_ID));

        self::assertSame('defender', $view->result['winner']);
        self::assertSame(['experience' => 6, 'onions' => 0, 'medals' => 0], $view->reward);
        self::assertSame(0, $this->saved(self::ATTACKER_USER)->wallet()->medals());
        self::assertSame(0, $this->saved(self::DEFENDER_USER)->wallet()->medals());
    }

    public function testBothSidesFightWithTheirWornItems(): void
    {
        $attacker = $this->character(self::ATTACKER_ID, self::ATTACKER_USER);
        $defender = $this->character(self::DEFENDER_ID, self::DEFENDER_USER);
        foreach ([[$attacker, ScriptedShop::GLOVES], [$defender, ScriptedShop::SHORTS]] as [$character, $itemId]) {
            ScriptedShop::stock($character, $this->clock->now());
            $character->buy($itemId);
            $character->equip($itemId);
            $this->characters->save($character);
        }

        $view = $this->handler()(new DuelCommand(self::ATTACKER_USER, self::DEFENDER_ID));

        self::assertSame(2, $view->attacker['strength']);
        self::assertSame(15, $view->attacker['maxHp']);
        self::assertSame(2, $view->defender['fighter']['endurance']);
        self::assertSame(25, $view->defender['fighter']['maxHp']);
    }

    public function testFightsTheSameRivalTwiceInARow(): void
    {
        $this->savePair();

        $this->handler()(new DuelCommand(self::ATTACKER_USER, self::DEFENDER_ID));
        $this->handler()(new DuelCommand(self::ATTACKER_USER, self::DEFENDER_ID));

        self::assertCount(2, $this->duels->all());
        self::assertSame(8, $this->saved(self::ATTACKER_USER)->fightPoints()->current($this->clock->now()));
    }

    public function testRefusesWithoutFightPointsAndChangesNothing(): void
    {
        $attacker = $this->character(self::ATTACKER_ID, self::ATTACKER_USER);
        $attacker->spendFightPoints(10, $this->clock->now());
        $this->characters->save($attacker);
        $this->characters->save($this->character(self::DEFENDER_ID, self::DEFENDER_USER));

        $this->expectException(InsufficientFightPoints::class);

        try {
            $this->handler()(new DuelCommand(self::ATTACKER_USER, self::DEFENDER_ID));
        } finally {
            self::assertSame([], $this->duels->all());
            self::assertSame(0, $this->saved(self::ATTACKER_USER)->experience()->points());
        }
    }

    public function testRefusesToDuelOneself(): void
    {
        $this->savePair();

        $this->expectException(SelfDuel::class);

        $this->handler()(new DuelCommand(self::ATTACKER_USER, self::ATTACKER_ID));
    }

    public function testFailsForUnknownOpponent(): void
    {
        $this->savePair();

        $this->expectException(OpponentNotFound::class);

        $this->handler()(new DuelCommand(self::ATTACKER_USER, '01a1a3a0-0000-7000-8000-00000000ffff'));
    }

    public function testFailsWithoutOwnCharacter(): void
    {
        $this->characters->save($this->character(self::DEFENDER_ID, self::DEFENDER_USER));

        $this->expectException(CharacterNotFound::class);

        $this->handler()(new DuelCommand(self::ATTACKER_USER, self::DEFENDER_ID));
    }

    private function savePair(): void
    {
        $this->characters->save($this->character(self::ATTACKER_ID, self::ATTACKER_USER));
        $this->characters->save($this->character(self::DEFENDER_ID, self::DEFENDER_USER));
    }

    private function saved(string $userId): Character
    {
        $character = $this->characters->ofUserId(UserId::fromString($userId));
        self::assertNotNull($character);

        return $character;
    }

    private function character(string $id, string $userId): Character
    {
        return Character::create(
            CharacterId::fromString($id),
            UserId::fromString($userId),
            new Appearance(0, 0, 0, 0, 0),
            $this->clock->now(),
        );
    }

    private function handler(): DuelHandler
    {
        return new DuelHandler(
            $this->characters,
            $this->duels,
            new InMemoryPlayerNicks([self::ATTACKER_USER => 'Cebulak', self::DEFENDER_USER => 'Rywal']),
            new FightEngine(SequenceRandomIntProvider::always(0)),
            new RewardPolicy(),
            $this->clock,
        );
    }
}
