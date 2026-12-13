<?php

declare(strict_types=1);

namespace App\Quest\Application\Command\StartQuest;

final readonly class StartQuestCommand
{
    public function __construct(
        public string $userId,
        public string $offerId,
    ) {
    }
}
