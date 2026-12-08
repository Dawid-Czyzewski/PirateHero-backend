<?php

declare(strict_types=1);

namespace App\Character\Application\Command\EquipItem;

final readonly class EquipItemCommand
{
    public function __construct(
        public string $userId,
        public int $backpackIndex,
    ) {
    }
}
