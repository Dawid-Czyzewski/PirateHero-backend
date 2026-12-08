<?php

declare(strict_types=1);

namespace App\Character\Domain\Exception;

final class BackpackPlaceOccupied extends \DomainException
{
    private function __construct(public readonly int $index, string $message)
    {
        parent::__construct($message);
    }

    public static function at(int $index): self
    {
        return new self($index, \sprintf('Backpack place %d is already taken.', $index));
    }
}
