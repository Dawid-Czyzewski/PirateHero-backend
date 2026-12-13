<?php

declare(strict_types=1);

namespace App\Quest\Domain\Exception;

final class QuestStillInProgress extends \DomainException
{
    private function __construct(public readonly int $remainingSeconds, string $message)
    {
        parent::__construct($message);
    }

    public static function endingIn(int $remainingSeconds): self
    {
        return new self($remainingSeconds, \sprintf('The quest ends in %d seconds.', $remainingSeconds));
    }
}
