<?php

declare(strict_types=1);

namespace App\Character\Application\Command\UnequipItem;

use App\Character\Domain\Exception\BackpackFull;
use App\Character\Domain\Exception\BackpackPlaceOccupied;
use App\Character\Domain\Exception\BackpackPlaceOutOfRange;
use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Domain\Exception\SlotEmpty;
use App\Character\Domain\Repository\CharacterRepository;
use App\Shared\Domain\Model\UserId;

final readonly class UnequipItemHandler
{
    public function __construct(private CharacterRepository $characters)
    {
    }

    /**
     * @throws CharacterNotFound
     * @throws SlotEmpty
     * @throws BackpackFull
     * @throws BackpackPlaceOccupied
     * @throws BackpackPlaceOutOfRange
     */
    public function __invoke(UnequipItemCommand $command): void
    {
        $userId = UserId::fromString($command->userId);
        $character = $this->characters->ofUserId($userId) ?? throw CharacterNotFound::forUser($userId);

        $character->unequip($command->slot, $command->backpackIndex);
        $this->characters->save($character);
    }
}
