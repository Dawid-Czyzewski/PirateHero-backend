<?php

declare(strict_types=1);

namespace App\Quest\Domain\Model;

final class QuestBalance
{
    public const SHORT_SECONDS = 300;
    public const MEDIUM_SECONDS = 900;
    public const LONG_SECONDS = 1800;
    public const MIN_DURATION_SECONDS = 1;

    public const SHORT_ENERGY = 5;
    public const MEDIUM_ENERGY = 10;
    public const LONG_ENERGY = 20;

    public const SHORT_REWARD_PERCENT = 100;
    public const MEDIUM_REWARD_PERCENT = 90;
    public const LONG_REWARD_PERCENT = 80;

    public const MAIN_REWARD_PERCENT = 60;
    public const SIDE_REWARD_PERCENT = 20;

    public const EXPERIENCE_PER_HOUR_BASE = 80;
    public const EXPERIENCE_PER_HOUR_PER_LEVEL = 20;
    public const ONIONS_PER_HOUR_BASE = 40;
    public const ONIONS_PER_HOUR_PER_LEVEL = 20;
    public const MIN_REWARD = 1;

    public const ITEM_TIER_CHANCE_PERCENT_FROM_LEVEL = [
        10 => [1 => 60, 2 => 30, 3 => 10],
        5 => [1 => 70, 2 => 25, 3 => 5],
    ];
    public const ITEM_TIER_CHANCE_PERCENT_AT_START = [1 => 80, 2 => 20, 3 => 0];

    public const SPEED_UP_SECONDS_PER_GOLD_TOOTH = 600;

    private function __construct()
    {
    }

    /**
     * @return non-empty-array<int, int>
     */
    public static function itemTierChancePercent(int $level): array
    {
        foreach (self::ITEM_TIER_CHANCE_PERCENT_FROM_LEVEL as $fromLevel => $chances) {
            if ($level >= $fromLevel) {
                return $chances;
            }
        }

        return self::ITEM_TIER_CHANCE_PERCENT_AT_START;
    }
}
