<?php

declare(strict_types=1);

namespace App\Character\Application\Query\GetShopOffer;

use App\Character\Application\Item\ItemView;
use App\Character\Domain\Model\InventoryBalance;
use App\Character\Domain\Model\ShopOffer;

final readonly class ShopOfferView
{
    /**
     * @param list<ItemView|null> $tiles
     */
    public function __construct(
        public array $tiles,
        public int $freeRerollInSeconds,
        public int $rerollCost,
    ) {
    }

    public static function fromOffer(ShopOffer $offer, \DateTimeImmutable $now): self
    {
        return new self(
            array_map(ItemView::fromNullableItem(...), $offer->tiles()),
            $offer->freeRerollInSeconds($now),
            InventoryBalance::REROLL_GOLD_TEETH,
        );
    }
}
