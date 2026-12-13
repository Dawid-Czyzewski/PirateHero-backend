<?php

declare(strict_types=1);

namespace App\Quest\Application\Command\ClaimQuest;

final readonly class ClaimQuestCommand
{
    public function __construct(public string $userId)
    {
    }
}
