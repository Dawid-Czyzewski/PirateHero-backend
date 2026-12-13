<?php

declare(strict_types=1);

namespace App\Quest\Application\Command\RerollQuests;

final readonly class RerollQuestsCommand
{
    public function __construct(public string $userId)
    {
    }
}
