<?php

declare(strict_types=1);

namespace App\Quest\Domain\Exception;

final class QuestOfferNotFound extends \DomainException
{
    private function __construct(public readonly string $offerId, string $message)
    {
        parent::__construct($message);
    }

    public static function withId(string $offerId): self
    {
        return new self($offerId, \sprintf('Quest offer "%s" not found.', $offerId));
    }
}
