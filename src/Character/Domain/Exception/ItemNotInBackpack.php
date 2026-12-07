<?php

declare(strict_types=1);

namespace App\Character\Domain\Exception;

final class ItemNotInBackpack extends \DomainException
{
    private function __construct(public readonly string $itemId, string $message)
    {
        parent::__construct($message);
    }

    public static function withId(string $itemId): self
    {
        return new self($itemId, \sprintf('Item %s is not in the backpack.', $itemId));
    }

    public static function atIndex(int $index): self
    {
        return new self((string) $index, \sprintf('Backpack place %d is empty.', $index));
    }
}
