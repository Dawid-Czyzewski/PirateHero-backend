<?php

declare(strict_types=1);

namespace App\Combat\Domain\Exception;

final class OpponentNotFound extends \DomainException
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('Opponent "%s" not found.', $id));
    }
}
