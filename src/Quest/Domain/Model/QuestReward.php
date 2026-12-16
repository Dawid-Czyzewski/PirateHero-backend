<?php

declare(strict_types=1);

namespace App\Quest\Domain\Model;

/**
 * @phpstan-import-type QuestItemData from QuestItem
 *
 * @phpstan-type QuestRewardData array{experience: int, onions: int, item: QuestItemData|null}
 */
final readonly class QuestReward
{
    public function __construct(
        public int $experience,
        public int $onions,
        public ?QuestItem $item = null,
    ) {
    }

    public static function forLevel(int $level, QuestLength $length, QuestProfile $profile, ?QuestItem $item = null): self
    {
        return new self(
            self::scaled(QuestBalance::EXPERIENCE_PER_HOUR_BASE + QuestBalance::EXPERIENCE_PER_HOUR_PER_LEVEL * $level, $length, $profile->experiencePercent()),
            self::scaled(QuestBalance::ONIONS_PER_HOUR_BASE + QuestBalance::ONIONS_PER_HOUR_PER_LEVEL * $level, $length, $profile->onionsPercent()),
            $item,
        );
    }

    /**
     * @param QuestRewardData $data
     */
    public static function fromArray(array $data): self
    {
        return new self($data['experience'], $data['onions'], null === $data['item'] ? null : QuestItem::fromArray($data['item']));
    }

    /**
     * @return QuestRewardData
     */
    public function toArray(): array
    {
        return ['experience' => $this->experience, 'onions' => $this->onions, 'item' => $this->item?->toArray()];
    }

    private static function scaled(int $perHour, QuestLength $length, int $sharePercent): int
    {
        return max(QuestBalance::MIN_REWARD, intdiv($perHour * $sharePercent * $length->baseSeconds() * $length->rewardPercent(), 3600 * 100 * 100));
    }
}
