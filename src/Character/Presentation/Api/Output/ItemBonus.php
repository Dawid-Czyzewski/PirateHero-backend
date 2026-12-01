<?php

declare(strict_types=1);

namespace App\Character\Presentation\Api\Output;

final readonly class ItemBonus
{
    public function __construct(
        public string $stat,
        public int $value,
    ) {
    }
}
