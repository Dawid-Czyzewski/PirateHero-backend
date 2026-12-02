<?php

declare(strict_types=1);

namespace App\Character\Domain\Exception;

final class ItemNotFound extends \DomainException
{
    private function __construct(public readonly string $itemId, string $message)
    {
        parent::__construct($message);
    }

    public static function withId(string $itemId): self
    {
        return new self($itemId, \sprintf('Item %s is not on offer in the shop.', $itemId));
    }
}
