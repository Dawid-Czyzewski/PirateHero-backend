<?php

declare(strict_types=1);

namespace App\Character\Domain\Exception;

final class BackpackPlaceOutOfRange extends \DomainException
{
    private function __construct(public readonly int $index, public readonly int $capacity, string $message)
    {
        parent::__construct($message);
    }

    public static function at(int $index, int $capacity): self
    {
        return new self($index, $capacity, \sprintf('Backpack place %d does not exist, places go from 0 to %d.', $index, $capacity - 1));
    }
}
