<?php

declare(strict_types=1);

namespace App\Quest\Domain\Repository;

use App\Quest\Domain\Model\QuestBoard;
use App\Quest\Domain\Model\QuestBoardId;

interface QuestBoardRepository
{
    public function ofId(QuestBoardId $id): ?QuestBoard;

    public function save(QuestBoard $board): void;
}
