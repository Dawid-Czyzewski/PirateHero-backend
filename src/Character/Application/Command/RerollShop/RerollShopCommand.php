<?php

declare(strict_types=1);

namespace App\Character\Application\Command\RerollShop;

final readonly class RerollShopCommand
{
    public function __construct(public string $userId)
    {
    }
}
