<?php

declare(strict_types=1);

namespace App\Quest\Application\Command\StartQuest;

use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Domain\Exception\InsufficientQuestEnergy;
use App\Quest\Application\Board\QuestBoards;
use App\Quest\Application\Board\QuestSettings;
use App\Quest\Application\Query\GetQuestBoard\QuestBoardView;
use App\Quest\Domain\Exception\QuestAlreadyActive;
use App\Quest\Domain\Exception\QuestOfferNotFound;
use Psr\Clock\ClockInterface;

final readonly class StartQuestHandler
{
    public function __construct(
        private QuestBoards $boards,
        private QuestSettings $settings,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws CharacterNotFound
     * @throws QuestAlreadyActive
     * @throws QuestOfferNotFound
     * @throws InsufficientQuestEnergy
     */
    public function __invoke(StartQuestCommand $command): QuestBoardView
    {
        $now = $this->clock->now();
        $player = $this->boards->of($command->userId);
        $player->character->spendQuestEnergy($player->board->startable($command->offerId)->energyCost(), $now);
        $player->board->start($command->offerId, $now, $this->settings->durationScale);
        $this->boards->save($player);

        return QuestBoardView::of($player, $now, $this->settings->durationScale);
    }
}
