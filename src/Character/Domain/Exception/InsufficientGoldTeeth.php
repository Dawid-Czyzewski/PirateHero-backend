<?php

declare(strict_types=1);

namespace App\Character\Domain\Exception;

final class InsufficientGoldTeeth extends \DomainException
{
    private function __construct(public readonly int $price, public readonly int $available, string $message)
    {
        parent::__construct($message);
    }

    public static function forPrice(int $price, int $available): self
    {
        return new self($price, $available, \sprintf('Not enough gold teeth: %d needed, %d available.', $price, $available));
    }
}
