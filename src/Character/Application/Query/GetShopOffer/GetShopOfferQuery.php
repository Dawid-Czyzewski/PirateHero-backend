<?php

declare(strict_types=1);

namespace App\Character\Application\Query\GetShopOffer;

final readonly class GetShopOfferQuery
{
    public function __construct(public string $userId)
    {
    }
}
