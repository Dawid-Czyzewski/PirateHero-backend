<?php

declare(strict_types=1);

namespace App\Quest\Application\Board;

use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Domain\Repository\CharacterRepository;
use App\Quest\Domain\Model\QuestBoard;
use App\Quest\Domain\Model\QuestBoardId;
use App\Quest\Domain\Repository\QuestBoardRepository;
use App\Shared\Domain\Model\UserId;
use App\Shared\Domain\Random\RandomIntProvider;

final readonly class QuestBoards
{
    public function __construct(
        private CharacterRepository $characters,
        private QuestBoardRepository $boards,
        private RandomIntProvider $random,
    ) {
    }

    /**
     * @throws CharacterNotFound
     */
    public function of(string $userId): PlayerQuests
    {
        $user = UserId::fromString($userId);
        $character = $this->characters->ofUserId($user) ?? throw CharacterNotFound::forUser($user);
        $boardId = QuestBoardId::fromString($character->id()->toString());
        $level = $character->level()->value();
        $board = $this->boards->ofId($boardId) ?? QuestBoard::open($boardId, $level, $this->random);
        $board->restockIfStale($level, $this->random);

        return new PlayerQuests($character, $board);
    }

    public function restock(PlayerQuests $player): void
    {
        $player->board->restockIfStale($player->character->level()->value(), $this->random);
    }

    public function reroll(PlayerQuests $player): void
    {
        $player->board->reroll($player->character->level()->value(), $this->random);
    }

    public function save(PlayerQuests $player): void
    {
        $this->characters->save($player->character);
        $this->boards->save($player->board);
    }
}
