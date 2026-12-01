<?php

declare(strict_types=1);

namespace App\Character\Domain\Model;

final readonly class Item
{
    public function __construct(
        public string $id,
        public Slot $slot,
        public int $tier,
        public string $name,
        public Stat $bonusStat,
        public int $bonusValue,
        public int $requiredLevel,
        public int $price,
    ) {
    }
}
