<?php

declare(strict_types=1);

namespace App\Tests\Unit\Combat\Domain;

use App\Combat\Domain\Model\Fighter;
use App\Combat\Domain\Model\FighterSide;
use App\Combat\Domain\Model\FightLog;
use App\Combat\Domain\Model\FightResult;
use App\Combat\Domain\Model\Reward;
use App\Combat\Domain\Service\RewardPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RewardPolicyTest extends TestCase
{
    /**
     * @return iterable<string, array{int, int, Reward}>
     */
    public static function victories(): iterable
    {
        yield 'same level' => [3, 3, new Reward(35, 25, 10, -5)];
        yield 'weaker opponent gives no bonus' => [5, 2, new Reward(30, 20, 10, -5)];
        yield 'stronger opponent adds medals' => [1, 4, new Reward(40, 30, 16, -5)];
    }

    #[DataProvider('victories')]
    public function testVictoryPaysByOpponentLevelAndTakesMedalsFromTheDefender(int $attackerLevel, int $defenderLevel, Reward $expected): void
    {
        self::assertEquals($expected, self::reward(FighterSide::Attacker, $attackerLevel, $defenderLevel));
    }

    public function testDefeatPaysAQuarterOfTheExperienceAndCostsMedals(): void
    {
        self::assertEquals(new Reward(8, 0, -5, 0), self::reward(FighterSide::Defender, 3, 3));
    }

    private static function reward(FighterSide $winner, int $attackerLevel, int $defenderLevel): Reward
    {
        return new RewardPolicy()->forDuel(
            new FightResult($winner, true, new FightLog([])),
            new Fighter('Atakujący', $attackerLevel, 1, 1, 1, 1),
            new Fighter('Obrońca', $defenderLevel, 1, 1, 1, 1),
        );
    }
}
