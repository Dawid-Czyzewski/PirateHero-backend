<?php

declare(strict_types=1);

namespace App\Quest\Domain\Model;

final class QuestBalance
{
    public const SHORT_SECONDS = 120;
    public const MEDIUM_SECONDS = 600;
    public const LONG_SECONDS = 1800;
    public const MIN_DURATION_SECONDS = 1;

    public const SHORT_REWARD_PERCENT = 100;
    public const MEDIUM_REWARD_PERCENT = 90;
    public const LONG_REWARD_PERCENT = 80;

    public const EXPERIENCE_PER_HOUR_BASE = 30;
    public const EXPERIENCE_PER_HOUR_PER_LEVEL = 10;
    public const ONIONS_PER_HOUR_BASE = 20;
    public const ONIONS_PER_HOUR_PER_LEVEL = 10;
    public const MIN_REWARD = 1;

    public const REROLL_GOLD_TEETH = 1;

    private function __construct()
    {
    }
}
