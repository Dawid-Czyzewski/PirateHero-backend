<?php

declare(strict_types=1);

namespace App\Combat\Domain\Exception;

final class SelfDuel extends \DomainException
{
    public static function create(): self
    {
        return new self('A character cannot duel itself.');
    }
}
