<?php

declare(strict_types=1);

namespace App\Quest\Domain\Model;

enum QuestLength: string
{
    case Short = 'short';
    case Medium = 'medium';
    case Long = 'long';

    public function baseSeconds(): int
    {
        return match ($this) {
            self::Short => QuestBalance::SHORT_SECONDS,
            self::Medium => QuestBalance::MEDIUM_SECONDS,
            self::Long => QuestBalance::LONG_SECONDS,
        };
    }

    public function rewardPercent(): int
    {
        return match ($this) {
            self::Short => QuestBalance::SHORT_REWARD_PERCENT,
            self::Medium => QuestBalance::MEDIUM_REWARD_PERCENT,
            self::Long => QuestBalance::LONG_REWARD_PERCENT,
        };
    }

    public function energyCost(): int
    {
        return match ($this) {
            self::Short => QuestBalance::SHORT_ENERGY,
            self::Medium => QuestBalance::MEDIUM_ENERGY,
            self::Long => QuestBalance::LONG_ENERGY,
        };
    }

    public function scaledSeconds(float $durationScale): int
    {
        return max(QuestBalance::MIN_DURATION_SECONDS, (int) round($this->baseSeconds() * $durationScale));
    }
}
