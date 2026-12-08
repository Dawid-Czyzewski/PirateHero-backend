<?php

declare(strict_types=1);

namespace App\Character\Application\Command\MoveBackpackItem;

final readonly class MoveBackpackItemCommand
{
    public function __construct(
        public string $userId,
        public int $from,
        public int $to,
    ) {
    }
}
