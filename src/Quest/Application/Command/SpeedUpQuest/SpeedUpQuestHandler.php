<?php

declare(strict_types=1);

namespace App\Quest\Application\Command\SpeedUpQuest;

use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Domain\Exception\InsufficientGoldTeeth;
use App\Quest\Application\Board\QuestBoards;
use App\Quest\Application\Board\QuestSettings;
use App\Quest\Application\Query\GetQuestBoard\QuestBoardView;
use App\Quest\Domain\Exception\NoActiveQuest;
use App\Quest\Domain\Exception\QuestAlreadyFinished;
use Psr\Clock\ClockInterface;

final readonly class SpeedUpQuestHandler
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
     * @throws QuestAlreadyFinished
     * @throws InsufficientGoldTeeth
     */
    public function __invoke(SpeedUpQuestCommand $command): QuestBoardView
    {
        $now = $this->clock->now();
        $player = $this->boards->of($command->userId);
        $player->character->spendGoldTeeth($player->board->speedUpCost($now));
        $player->board->speedUp($now);
        $this->boards->save($player);

        return QuestBoardView::of($player, $now, $this->settings->durationScale);
    }
}
