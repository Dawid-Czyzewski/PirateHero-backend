<?php

declare(strict_types=1);

namespace App\Quest\Application\Board;

use App\Character\Domain\Model\Character;
use App\Quest\Domain\Model\QuestBoard;

final readonly class PlayerQuests
{
    public function __construct(
        public Character $character,
        public QuestBoard $board,
    ) {
    }
}
