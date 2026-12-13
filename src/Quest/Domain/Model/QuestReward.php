<?php

declare(strict_types=1);

namespace App\Quest\Domain\Model;

final readonly class QuestReward
{
    public function __construct(
        public int $experience,
        public int $onions,
    ) {
    }

    public static function forLevel(int $level, QuestLength $length): self
    {
        return new self(
            self::scaled(QuestBalance::EXPERIENCE_PER_HOUR_BASE + QuestBalance::EXPERIENCE_PER_HOUR_PER_LEVEL * $level, $length),
            self::scaled(QuestBalance::ONIONS_PER_HOUR_BASE + QuestBalance::ONIONS_PER_HOUR_PER_LEVEL * $level, $length),
        );
    }

    /**
     * @return array{experience: int, onions: int}
     */
    public function toArray(): array
    {
        return ['experience' => $this->experience, 'onions' => $this->onions];
    }

    private static function scaled(int $perHour, QuestLength $length): int
    {
        return max(QuestBalance::MIN_REWARD, intdiv($perHour * $length->baseSeconds() * $length->rewardPercent(), 3600 * 100));
    }
}
