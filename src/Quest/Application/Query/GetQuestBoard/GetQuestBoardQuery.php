<?php

declare(strict_types=1);

namespace App\Quest\Application\Query\GetQuestBoard;

final readonly class GetQuestBoardQuery
{
    public function __construct(public string $userId)
    {
    }
}
