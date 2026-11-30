<?php

declare(strict_types=1);

namespace App\Combat\Application\Query\ListOpponents;

final readonly class ListOpponentsQuery
{
    public function __construct(public string $userId)
    {
    }
}
