<?php

declare(strict_types=1);

namespace App\Character\Application\Command\UnequipItem;

use App\Character\Domain\Model\Slot;

final readonly class UnequipItemCommand
{
    public function __construct(
        public string $userId,
        public Slot $slot,
        public ?int $backpackIndex = null,
    ) {
    }
}
