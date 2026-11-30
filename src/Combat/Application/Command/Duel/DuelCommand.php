<?php

declare(strict_types=1);

namespace App\Combat\Application\Command\Duel;

final readonly class DuelCommand
{
    public function __construct(
        public string $userId,
        public string $opponentId,
    ) {
    }
}
