<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Random;

use App\Shared\Domain\Random\RandomIntProvider;

final readonly class PhpRandomIntProvider implements RandomIntProvider
{
    public function between(int $min, int $max): int
    {
        return random_int($min, $max);
    }
}
