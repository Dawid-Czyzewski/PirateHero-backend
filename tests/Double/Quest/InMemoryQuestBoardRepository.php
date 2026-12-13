<?php

declare(strict_types=1);

namespace App\Tests\Double\Quest;

use App\Quest\Domain\Model\QuestBoard;
use App\Quest\Domain\Model\QuestBoardId;
use App\Quest\Domain\Repository\QuestBoardRepository;

final class InMemoryQuestBoardRepository implements QuestBoardRepository
{
    /** @var array<string, QuestBoard> */
    private array $boards = [];

    public function ofId(QuestBoardId $id): ?QuestBoard
    {
        return $this->boards[$id->toString()] ?? null;
    }

    public function save(QuestBoard $board): void
    {
        $this->boards[$board->id()->toString()] = $board;
    }
}
