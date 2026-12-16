<?php

declare(strict_types=1);

namespace App\Quest\Application\Command\ClaimQuest;

use App\Character\Domain\Exception\BackpackFull;
use App\Character\Domain\Exception\CharacterNotFound;
use App\Quest\Application\Board\QuestBoards;
use App\Quest\Application\Board\QuestSettings;
use App\Quest\Application\Query\GetQuestBoard\QuestBoardView;
use App\Quest\Application\Reward\QuestItemReward;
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
     * @throws BackpackFull
     */
    public function __invoke(ClaimQuestCommand $command): ClaimQuestView
    {
        $now = $this->clock->now();
        $player = $this->boards->of($command->userId);
        $offer = $player->board->claimable($now);
        $item = QuestItemReward::of($offer);
        $backpackIndex = null === $item ? null : $player->character->receiveItem($item);
        $reward = $player->board->claim($now);

        $levelBefore = $player->character->level()->value();
        $player->character->gainExperience($reward->experience);
        $player->character->earnOnions($reward->onions);
        $this->boards->restock($player);
        $this->boards->save($player);

        return new ClaimQuestView(
            ['experience' => $reward->experience, 'onions' => $reward->onions, 'item' => QuestItemReward::viewOf($offer), 'backpackIndex' => $backpackIndex],
            ['before' => $levelBefore, 'after' => $player->character->level()->value()],
            QuestBoardView::of($player, $now, $this->settings->durationScale),
        );
    }
}
