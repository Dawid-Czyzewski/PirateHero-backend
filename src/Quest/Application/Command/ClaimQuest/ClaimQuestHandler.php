<?php

declare(strict_types=1);

namespace App\Quest\Application\Command\ClaimQuest;

use App\Character\Domain\Exception\CharacterNotFound;
use App\Quest\Application\Board\QuestBoards;
use App\Quest\Application\Board\QuestSettings;
use App\Quest\Application\Query\GetQuestBoard\QuestBoardView;
use App\Quest\Domain\Exception\NoActiveQuest;
use App\Quest\Domain\Exception\QuestStillInProgress;
use Psr\Clock\ClockInterface;

final readonly class ClaimQuestHandler
{
    public function __construct(
        private QuestBoards $boards,
        private QuestSettings $settings,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws CharacterNotFound
     * @throws NoActiveQuest
     * @throws QuestStillInProgress
     */
    public function __invoke(ClaimQuestCommand $command): ClaimQuestView
    {
        $now = $this->clock->now();
        $player = $this->boards->of($command->userId);
        $reward = $player->board->claim($now);

        $levelBefore = $player->character->level()->value();
        $player->character->gainExperience($reward->experience);
        $player->character->earnOnions($reward->onions);
        $this->boards->restock($player);
        $this->boards->save($player);

        return new ClaimQuestView(
            $reward->toArray(),
            ['before' => $levelBefore, 'after' => $player->character->level()->value()],
            QuestBoardView::fromBoard($player->board, $now, $this->settings->durationScale),
        );
    }
}
