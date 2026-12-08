<?php

declare(strict_types=1);

namespace App\Character\Domain\Model;

final readonly class ItemTarget
{
    private function __construct(
        public ?int $backpackIndex,
        public ?Slot $slot,
    ) {
    }

    public static function backpack(?int $index = null): self
    {
        return new self($index, null);
    }

    public static function slot(Slot $slot): self
    {
        return new self(null, $slot);
    }
}
