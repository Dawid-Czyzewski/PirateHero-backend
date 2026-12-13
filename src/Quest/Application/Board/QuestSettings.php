<?php

declare(strict_types=1);

namespace App\Quest\Application\Board;

final readonly class QuestSettings
{
    public function __construct(public float $durationScale)
    {
        if ($durationScale <= 0) {
            throw new \InvalidArgumentException(\sprintf('Quest duration scale must be positive, %s given.', $durationScale));
        }
    }
}
