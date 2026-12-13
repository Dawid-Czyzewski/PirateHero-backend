<?php

declare(strict_types=1);

namespace App\Quest\Domain\Exception;

final class QuestAlreadyActive extends \DomainException
{
    public static function create(): self
    {
        return new self('Another quest is already in progress.');
    }
}
