<?php

declare(strict_types=1);

namespace App\Quest\Application\Query\GetQuestBoard;

use App\Character\Domain\Exception\CharacterNotFound;
use App\Quest\Application\Board\QuestBoards;
use App\Quest\Application\Board\QuestSettings;
use Psr\Clock\ClockInterface;

final readonly class GetQuestBoardHandler
{
    public function __construct(
        private QuestBoards $boards,
        private QuestSettings $settings,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws CharacterNotFound
     */
    public function __invoke(GetQuestBoardQuery $query): QuestBoardView
    {
        $player = $this->boards->of($query->userId);
        $this->boards->save($player);

        return QuestBoardView::fromBoard($player->board, $this->clock->now(), $this->settings->durationScale);
    }
}
