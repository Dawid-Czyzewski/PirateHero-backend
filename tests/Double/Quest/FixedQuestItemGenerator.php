<?php

declare(strict_types=1);

namespace App\Tests\Double\Quest;

use App\Quest\Domain\Model\QuestItem;
use App\Quest\Domain\Service\QuestItemGenerator;

final class FixedQuestItemGenerator implements QuestItemGenerator
{
    /** @var list<array<int, int>> */
    public array $chances = [];

    public function roll(int $level, array $tierChancePercent): QuestItem
    {
        $this->chances[] = $tierChancePercent;

        return new QuestItem('gloves', 2, $level);
    }
}
