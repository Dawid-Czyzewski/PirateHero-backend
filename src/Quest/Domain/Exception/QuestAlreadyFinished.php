<?php

declare(strict_types=1);

namespace App\Quest\Domain\Exception;

final class QuestAlreadyFinished extends \DomainException
{
    public static function create(): self
    {
        return new self('The quest is already finished and waits to be claimed.');
    }
}
