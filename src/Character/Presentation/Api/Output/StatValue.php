<?php

declare(strict_types=1);

namespace App\Character\Presentation\Api\Output;

final readonly class StatValue
{
    public function __construct(
        public int $base,
        public int $items,
        public int $total,
    ) {
    }
}
