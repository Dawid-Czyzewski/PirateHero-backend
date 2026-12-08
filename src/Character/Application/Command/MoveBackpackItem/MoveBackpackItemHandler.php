<?php

declare(strict_types=1);

namespace App\Character\Application\Command\MoveBackpackItem;

use App\Character\Domain\Exception\BackpackPlaceOutOfRange;
use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Domain\Exception\ItemNotInBackpack;
use App\Character\Domain\Repository\CharacterRepository;
use App\Shared\Domain\Model\UserId;

final readonly class MoveBackpackItemHandler
{
    public function __construct(private CharacterRepository $characters)
    {
    }

    /**
     * @throws CharacterNotFound
     * @throws ItemNotInBackpack
     * @throws BackpackPlaceOutOfRange
     */
    public function __invoke(MoveBackpackItemCommand $command): void
    {
        $userId = UserId::fromString($command->userId);
        $character = $this->characters->ofUserId($userId) ?? throw CharacterNotFound::forUser($userId);

        $character->moveInBackpack($command->from, $command->to);
        $this->characters->save($character);
    }
}
