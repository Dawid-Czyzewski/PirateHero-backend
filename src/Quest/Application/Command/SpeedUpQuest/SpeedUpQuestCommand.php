<?php

declare(strict_types=1);

namespace App\Quest\Application\Command\SpeedUpQuest;

final readonly class SpeedUpQuestCommand
{
    public function __construct(public string $userId)
    {
    }
}
