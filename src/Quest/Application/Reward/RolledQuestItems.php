<?php

declare(strict_types=1);

namespace App\Quest\Application\Reward;

use App\Character\Domain\Model\ItemGenerator;
use App\Quest\Domain\Model\QuestItem;
use App\Quest\Domain\Service\QuestItemGenerator;
use App\Shared\Domain\Random\RandomIntProvider;

final readonly class RolledQuestItems implements QuestItemGenerator
{
    private const ROLL_ID = 'quest';

    public function __construct(private RandomIntProvider $random)
    {
    }

    public function roll(int $level, array $tierChancePercent): QuestItem
    {
        $item = ItemGenerator::roll(self::ROLL_ID, $level, $tierChancePercent, $this->random);

        return new QuestItem($item->slot->value, $item->tier, $item->level);
    }
}
