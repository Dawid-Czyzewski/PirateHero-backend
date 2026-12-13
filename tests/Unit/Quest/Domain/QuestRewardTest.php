<?php

declare(strict_types=1);

namespace App\Tests\Unit\Quest\Domain;

use App\Character\Domain\Model\FightPoints;
use App\Combat\Domain\Model\CombatBalance;
use App\Quest\Domain\Model\QuestLength;
use App\Quest\Domain\Model\QuestReward;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class QuestRewardTest extends TestCase
{
    /**
     * @return iterable<string, array{int, QuestLength, int, int}>
     */
    public static function rewards(): iterable
    {
        yield 'level 1 short' => [1, QuestLength::Short, 1, 1];
        yield 'level 1 medium' => [1, QuestLength::Medium, 6, 4];
        yield 'level 1 long' => [1, QuestLength::Long, 16, 12];
        yield 'level 5 long' => [5, QuestLength::Long, 32, 28];
        yield 'level 10 short' => [10, QuestLength::Short, 4, 4];
        yield 'level 10 long' => [10, QuestLength::Long, 52, 48];
    }

    #[DataProvider('rewards')]
    public function testRewardFollowsTheHourlyRateOfTheLevel(int $level, QuestLength $length, int $experience, int $onions): void
    {
        $reward = QuestReward::forLevel($level, $length);

        self::assertSame($experience, $reward->experience);
        self::assertSame($onions, $reward->onions);
    }

    public function testRewardGrowsWithLevel(): void
    {
        foreach (QuestLength::cases() as $length) {
            for ($level = 1; $level < 50; ++$level) {
                $lower = QuestReward::forLevel($level, $length);
                $higher = QuestReward::forLevel($level + 1, $length);
                self::assertGreaterThanOrEqual($lower->experience, $higher->experience);
                self::assertGreaterThanOrEqual($lower->onions, $higher->onions);
            }
            self::assertGreaterThan(QuestReward::forLevel(1, $length)->experience, QuestReward::forLevel(50, $length)->experience);
            self::assertGreaterThan(QuestReward::forLevel(1, $length)->onions, QuestReward::forLevel(50, $length)->onions);
        }
    }

    public function testAnHourOfQuestsPaysLessThanAnHourOfWonDuels(): void
    {
        $duelsPerHour = intdiv(3600, FightPoints::SECONDS_PER_POINT);

        for ($level = 1; $level <= 50; ++$level) {
            $duelExperience = $duelsPerHour * (CombatBalance::WIN_BASE_EXPERIENCE + CombatBalance::WIN_EXPERIENCE_PER_OPPONENT_LEVEL * $level);
            $duelOnions = $duelsPerHour * (CombatBalance::WIN_BASE_ONIONS + CombatBalance::WIN_ONIONS_PER_OPPONENT_LEVEL * $level);
            foreach (QuestLength::cases() as $length) {
                $questsPerHour = intdiv(3600, $length->baseSeconds());
                $reward = QuestReward::forLevel($level, $length);
                self::assertLessThan($duelExperience, $questsPerHour * $reward->experience, \sprintf('Level %d %s experience.', $level, $length->value));
                self::assertLessThan($duelOnions, $questsPerHour * $reward->onions, \sprintf('Level %d %s onions.', $level, $length->value));
            }
        }
    }

    public function testLongerQuestsPayLessPerMinute(): void
    {
        $short = QuestReward::forLevel(20, QuestLength::Short);
        $long = QuestReward::forLevel(20, QuestLength::Long);

        self::assertLessThan($short->experience * 15, $long->experience);
        self::assertLessThan($short->onions * 15, $long->onions);
    }
}
