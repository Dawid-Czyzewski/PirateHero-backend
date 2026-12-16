<?php

declare(strict_types=1);

namespace App\Quest\Domain\Model;

enum QuestProfile: string
{
    case Experience = 'experience';
    case Onions = 'onions';
    case Item = 'item';

    /**
     * @return non-empty-list<QuestLength>
     */
    public function lengths(): array
    {
        return self::Item === $this ? [QuestLength::Long] : QuestLength::cases();
    }

    public function experiencePercent(): int
    {
        return self::Experience === $this ? QuestBalance::MAIN_REWARD_PERCENT : QuestBalance::SIDE_REWARD_PERCENT;
    }

    public function onionsPercent(): int
    {
        return self::Onions === $this ? QuestBalance::MAIN_REWARD_PERCENT : QuestBalance::SIDE_REWARD_PERCENT;
    }
}
