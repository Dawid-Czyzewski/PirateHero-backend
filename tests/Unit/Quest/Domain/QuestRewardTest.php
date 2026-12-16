<?php

declare(strict_types=1);

namespace App\Tests\Unit\Quest\Domain;

use App\Character\Domain\Model\FightPoints;
use App\Character\Domain\Model\InventoryBalance;
use App\Character\Domain\Model\Item;
use App\Character\Domain\Model\QuestEnergy;
use App\Character\Domain\Model\Slot;
use App\Combat\Domain\Model\CombatBalance;
use App\Quest\Domain\Model\QuestBalance;
use App\Quest\Domain\Model\QuestLength;
use App\Quest\Domain\Model\QuestProfile;
use App\Quest\Domain\Model\QuestReward;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class QuestRewardTest extends TestCase
{
    private const LEVELS = 50;

    /**
     * @return iterable<string, array{int, QuestLength, QuestProfile, int, int}>
     */
    public static function rewards(): iterable
    {
        yield 'level 1 short experience' => [1, QuestLength::Short, QuestProfile::Experience, 5, 1];
        yield 'level 1 medium onions' => [1, QuestLength::Medium, QuestProfile::Onions, 4, 8];
        yield 'level 1 long experience' => [1, QuestLength::Long, QuestProfile::Experience, 24, 4];
        yield 'level 1 long onions' => [1, QuestLength::Long, QuestProfile::Onions, 8, 14];
        yield 'level 1 long item' => [1, QuestLength::Long, QuestProfile::Item, 8, 4];
        yield 'level 10 long experience' => [10, QuestLength::Long, QuestProfile::Experience, 67, 19];
        yield 'level 10 long onions' => [10, QuestLength::Long, QuestProfile::Onions, 22, 57];
        yield 'level 10 long item' => [10, QuestLength::Long, QuestProfile::Item, 22, 19];
    }

    #[DataProvider('rewards')]
    public function testRewardFollowsTheProfileAndTheLevel(int $level, QuestLength $length, QuestProfile $profile, int $experience, int $onions): void
    {
        $reward = QuestReward::forLevel($level, $length, $profile);

        self::assertSame($experience, $reward->experience);
        self::assertSame($onions, $reward->onions);
    }

    public function testEachProfileLeadsInItsOwnReward(): void
    {
        for ($level = 1; $level <= self::LEVELS; ++$level) {
            foreach (QuestLength::cases() as $length) {
                $experience = QuestReward::forLevel($level, $length, QuestProfile::Experience);
                $onions = QuestReward::forLevel($level, $length, QuestProfile::Onions);

                self::assertGreaterThan($onions->experience, $experience->experience);
                self::assertGreaterThan($experience->onions, $onions->onions);
            }
        }
    }

    public function testRewardNeverDropsWithLevel(): void
    {
        foreach (QuestProfile::cases() as $profile) {
            for ($level = 1; $level < self::LEVELS; ++$level) {
                $lower = QuestReward::forLevel($level, QuestLength::Long, $profile);
                $higher = QuestReward::forLevel($level + 1, QuestLength::Long, $profile);
                self::assertGreaterThanOrEqual($lower->experience, $higher->experience);
                self::assertGreaterThanOrEqual($lower->onions, $higher->onions);
            }
        }
    }

    public function testAnHourOfQuestsPaysLessThanAnHourOfWonDuels(): void
    {
        foreach (QuestProfile::cases() as $profile) {
            foreach ($profile->lengths() as $length) {
                $questsPerHour = intdiv(3600, $length->baseSeconds());
                for ($level = 1; $level <= self::LEVELS; ++$level) {
                    [$duelExperience, $duelOnions] = self::duelHour($level);
                    $reward = QuestReward::forLevel($level, $length, $profile);
                    self::assertLessThan($duelExperience, $questsPerHour * $reward->experience);
                    self::assertLessThan($duelOnions, $questsPerHour * $reward->onions);
                }
            }
        }
    }

    public function testSellingQuestItemsPaysLessThanAnHourOfWonDuels(): void
    {
        $questsPerHour = intdiv(3600, QuestLength::Long->baseSeconds());

        for ($level = 1; $level <= self::LEVELS; ++$level) {
            $averageSale = 0.0;
            foreach (QuestBalance::itemTierChancePercent($level) as $tier => $chance) {
                $averageSale += $chance / 100 * Item::forLevel('any-id', Slot::Gloves, $tier, $level)->sellPrice;
            }
            $onions = QuestReward::forLevel($level, QuestLength::Long, QuestProfile::Item)->onions;
            self::assertLessThan(self::duelHour($level)[1], $questsPerHour * ($onions + $averageSale), \sprintf('Level %d.', $level));
        }
    }

    public function testRegeneratedEnergyPaysForLessThanAnHourOfLongQuests(): void
    {
        $energyPerHour = intdiv(3600, QuestEnergy::SECONDS_PER_POINT);

        self::assertLessThan(intdiv(3600, QuestLength::Long->baseSeconds()) * QuestLength::Long->energyCost(), $energyPerHour);
    }

    public function testBetterItemsComeWithTheLevel(): void
    {
        self::assertSame([1 => 80, 2 => 20, 3 => 0], QuestBalance::itemTierChancePercent(1));
        self::assertSame([1 => 80, 2 => 20, 3 => 0], QuestBalance::itemTierChancePercent(4));
        self::assertSame([1 => 70, 2 => 25, 3 => 5], QuestBalance::itemTierChancePercent(5));
        self::assertSame([1 => 70, 2 => 25, 3 => 5], QuestBalance::itemTierChancePercent(9));
        self::assertSame(InventoryBalance::TIER_CHANCE_PERCENT, QuestBalance::itemTierChancePercent(10));
    }

    /**
     * @return array{int, int}
     */
    private static function duelHour(int $level): array
    {
        $duels = intdiv(3600, FightPoints::SECONDS_PER_POINT);

        return [
            $duels * (CombatBalance::WIN_BASE_EXPERIENCE + CombatBalance::WIN_EXPERIENCE_PER_OPPONENT_LEVEL * $level),
            $duels * (CombatBalance::WIN_BASE_ONIONS + CombatBalance::WIN_ONIONS_PER_OPPONENT_LEVEL * $level),
        ];
    }
}
