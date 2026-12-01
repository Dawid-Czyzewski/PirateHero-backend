<?php

declare(strict_types=1);

namespace App\Character\Domain\Exception;

final class BackpackFull extends \DomainException
{
    private function __construct(public readonly int $capacity, string $message)
    {
        parent::__construct($message);
    }

    public static function withCapacity(int $capacity): self
    {
        return new self($capacity, \sprintf('Backpack is full (%d items).', $capacity));
    }
}
