<?php

declare(strict_types=1);

namespace App\Character\Domain\Exception;

use App\Character\Domain\Model\Slot;

final class SlotMismatch extends \DomainException
{
    private function __construct(public readonly Slot $itemSlot, public readonly Slot $target, string $message)
    {
        parent::__construct($message);
    }

    public static function of(Slot $itemSlot, Slot $target): self
    {
        return new self($itemSlot, $target, \sprintf('A %s item does not fit the %s slot.', $itemSlot->value, $target->value));
    }
}
