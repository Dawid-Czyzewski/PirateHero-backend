<?php

declare(strict_types=1);

namespace App\Combat\Domain\Exception;

final class RematchTooSoon extends \DomainException
{
    private function __construct(public readonly int $minutesLeft, string $message)
    {
        parent::__construct($message);
    }

    public static function inMinutes(int $minutesLeft): self
    {
        return new self($minutesLeft, \sprintf('Rematch available in %d minutes.', $minutesLeft));
    }
}
