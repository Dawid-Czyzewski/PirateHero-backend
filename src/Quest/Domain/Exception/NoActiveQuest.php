<?php

declare(strict_types=1);

namespace App\Quest\Domain\Exception;

final class NoActiveQuest extends \DomainException
{
    public static function create(): self
    {
        return new self('There is no active quest to claim.');
    }
}
