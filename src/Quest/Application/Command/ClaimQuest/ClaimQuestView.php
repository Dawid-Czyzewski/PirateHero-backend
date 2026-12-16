<?php

declare(strict_types=1);

namespace App\Quest\Application\Command\ClaimQuest;

use App\Quest\Application\Query\GetQuestBoard\QuestBoardView;
use App\Quest\Application\Reward\QuestItemReward;

/**
 * @phpstan-import-type QuestItemView from QuestItemReward
 */
final readonly class ClaimQuestView
{
    /**
     * @param array{experience: int, onions: int, item: QuestItemView|null, backpackIndex: int|null} $reward
     * @param array{before: int, after: int}                                                         $level
     */
    public function __construct(
        public array $reward,
        public array $level,
        public QuestBoardView $quests,
    ) {
    }
}
