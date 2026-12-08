<?php

declare(strict_types=1);

namespace App\Character\Presentation\Api;

use App\Character\Domain\Model\InventoryBalance;
use App\Character\Presentation\Api\State\ItemHttpErrors;

final class BackpackIndex
{
    private function __construct()
    {
    }

    /**
     * @phpstan-assert-if-true int $index
     */
    public static function isValid(mixed $index): bool
    {
        return \is_int($index) && $index >= 0 && $index < InventoryBalance::BACKPACK_CAPACITY;
    }

    public static function message(): string
    {
        return \sprintf(ItemHttpErrors::BACKPACK_PLACE_OUT_OF_RANGE, InventoryBalance::BACKPACK_CAPACITY - 1);
    }
}
