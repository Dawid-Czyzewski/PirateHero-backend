<?php

declare(strict_types=1);

namespace App\Combat\Domain\Model;

final readonly class Reward
{
    public function __construct(
        public int $experience,
        public int $onions,
        public int $medals,
        public int $defenderMedals,
    ) {
    }
}
