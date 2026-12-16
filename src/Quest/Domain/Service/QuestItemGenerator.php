<?php

declare(strict_types=1);

namespace App\Quest\Domain\Service;

use App\Quest\Domain\Model\QuestItem;

interface QuestItemGenerator
{
    /**
     * @param non-empty-array<int, int> $tierChancePercent
     */
    public function roll(int $level, array $tierChancePercent): QuestItem;
}
