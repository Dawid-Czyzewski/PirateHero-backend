<?php

declare(strict_types=1);

namespace App\Quest\Application\Command\RerollQuests;

use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Domain\Exception\InsufficientGoldTeeth;
use App\Quest\Application\Board\QuestBoards;
use App\Quest\Application\Board\QuestSettings;
use App\Quest\Application\Query\GetQuestBoard\QuestBoardView;
use App\Quest\Domain\Exception\QuestAlreadyActive;
use App\Quest\Domain\Model\QuestBalance;
use Psr\Clock\ClockInterface;

final readonly class RerollQuestsHandler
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
     * @throws InsufficientGoldTeeth
     */
    public function __invoke(RerollQuestsCommand $command): QuestBoardView
    {
        $player = $this->boards->of($command->userId);
        $this->boards->reroll($player);
        $player->character->spendGoldTeeth(QuestBalance::REROLL_GOLD_TEETH);
        $this->boards->save($player);

        return QuestBoardView::fromBoard($player->board, $this->clock->now(), $this->settings->durationScale);
    }
}
