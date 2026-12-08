<?php

declare(strict_types=1);

namespace App\Character\Application\Command\BuyItem;

use App\Character\Domain\Exception\BackpackFull;
use App\Character\Domain\Exception\BackpackPlaceOccupied;
use App\Character\Domain\Exception\BackpackPlaceOutOfRange;
use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Domain\Exception\InsufficientOnions;
use App\Character\Domain\Exception\ItemNotFound;
use App\Character\Domain\Exception\SlotMismatch;
use App\Character\Domain\Repository\CharacterRepository;
use App\Shared\Domain\Model\UserId;

final readonly class BuyItemHandler
{
    public function __construct(private CharacterRepository $characters)
    {
    }

    /**
     * @throws CharacterNotFound
     * @throws ItemNotFound
     * @throws InsufficientOnions
     * @throws BackpackFull
     * @throws BackpackPlaceOccupied
     * @throws BackpackPlaceOutOfRange
     * @throws SlotMismatch
     */
    public function __invoke(BuyItemCommand $command): void
    {
        $userId = UserId::fromString($command->userId);
        $character = $this->characters->ofUserId($userId) ?? throw CharacterNotFound::forUser($userId);

        $character->buy($command->itemId, $command->target);
        $this->characters->save($character);
    }
}
