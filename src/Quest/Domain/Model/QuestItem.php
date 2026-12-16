<?php

declare(strict_types=1);

namespace App\Quest\Domain\Model;

/**
 * @phpstan-type QuestItemData array{slot: string, tier: int, level: int}
 */
final readonly class QuestItem
{
    public function __construct(
        public string $slot,
        public int $tier,
        public int $level,
    ) {
    }

    /**
     * @param QuestItemData $data
     */
    public static function fromArray(array $data): self
    {
        return new self($data['slot'], $data['tier'], $data['level']);
    }

    /**
     * @return QuestItemData
     */
    public function toArray(): array
    {
        return ['slot' => $this->slot, 'tier' => $this->tier, 'level' => $this->level];
    }
}
