<?php

declare(strict_types=1);

namespace App\Character\Application\Command\SellItem;

use App\Character\Domain\Exception\BackpackPlaceOutOfRange;
use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Domain\Exception\ItemNotInBackpack;
use App\Character\Domain\Exception\SlotEmpty;
use App\Character\Domain\Repository\CharacterRepository;
use App\Shared\Domain\Model\UserId;

final readonly class SellItemHandler
{
    public function __construct(private CharacterRepository $characters)
    {
    }

    /**
     * @throws CharacterNotFound
     * @throws ItemNotInBackpack
     * @throws SlotEmpty
     * @throws BackpackPlaceOutOfRange
     */
    public function __invoke(SellItemCommand $command): int
    {
        $userId = UserId::fromString($command->userId);
        $character = $this->characters->ofUserId($userId) ?? throw CharacterNotFound::forUser($userId);

        $earned = $character->sell($command->source);
        $this->characters->save($character);

        return $earned;
    }
}
