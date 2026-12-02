<?php

declare(strict_types=1);

namespace App\Character\Application\Command\RerollShop;

use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Domain\Exception\InsufficientGoldTeeth;
use App\Character\Domain\Repository\CharacterRepository;
use App\Shared\Domain\Model\UserId;
use App\Shared\Domain\Random\RandomIntProvider;
use Psr\Clock\ClockInterface;

final readonly class RerollShopHandler
{
    public function __construct(
        private CharacterRepository $characters,
        private RandomIntProvider $random,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws CharacterNotFound
     * @throws InsufficientGoldTeeth
     */
    public function __invoke(RerollShopCommand $command): void
    {
        $userId = UserId::fromString($command->userId);
        $character = $this->characters->ofUserId($userId) ?? throw CharacterNotFound::forUser($userId);

        $character->rerollShop($this->clock->now(), $this->random);
        $this->characters->save($character);
    }
}
