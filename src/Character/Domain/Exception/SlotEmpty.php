<?php

declare(strict_types=1);

namespace App\Character\Domain\Exception;

use App\Character\Domain\Model\Slot;

final class SlotEmpty extends \DomainException
{
    private function __construct(public readonly Slot $slot, string $message)
    {
        parent::__construct($message);
    }

    public static function of(Slot $slot): self
    {
        return new self($slot, \sprintf('Nothing is equipped in the %s slot.', $slot->value));
    }
}
