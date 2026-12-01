<?php

declare(strict_types=1);

namespace App\Character\Domain\Exception;

final class LevelTooLow extends \DomainException
{
    private function __construct(public readonly int $required, public readonly int $current, string $message)
    {
        parent::__construct($message);
    }

    public static function forItem(int $required, int $current): self
    {
        return new self($required, $current, \sprintf('Level %d required, %d reached.', $required, $current));
    }
}
