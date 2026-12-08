<?php

declare(strict_types=1);

namespace App\Character\Domain\Exception;

final class ItemNotInBackpack extends \DomainException
{
    private function __construct(public readonly int $index, string $message)
    {
        parent::__construct($message);
    }

    public static function atIndex(int $index): self
    {
        return new self($index, \sprintf('Backpack place %d is empty.', $index));
    }
}
