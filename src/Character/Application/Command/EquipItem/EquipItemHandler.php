<?php

declare(strict_types=1);

namespace App\Character\Application\Command\EquipItem;

use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Domain\Exception\ItemNotInBackpack;
use App\Character\Domain\Repository\CharacterRepository;
use App\Shared\Domain\Model\UserId;

final readonly class EquipItemHandler
{
    public function __construct(private CharacterRepository $characters)
    {
    }

    /**
     * @throws CharacterNotFound
     * @throws ItemNotInBackpack
     */
    public function __invoke(EquipItemCommand $command): void
    {
        $userId = UserId::fromString($command->userId);
        $character = $this->characters->ofUserId($userId) ?? throw CharacterNotFound::forUser($userId);

        $character->equip($command->itemId);
        $this->characters->save($character);
    }
}
