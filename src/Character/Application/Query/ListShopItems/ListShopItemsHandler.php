<?php

declare(strict_types=1);

namespace App\Character\Application\Query\ListShopItems;

use App\Character\Application\Item\ItemView;
use App\Character\Domain\Model\ItemCatalog;

final readonly class ListShopItemsHandler
{
    /**
     * @return list<ItemView>
     */
    public function __invoke(): array
    {
        return array_map(ItemView::fromItem(...), ItemCatalog::all());
    }
}
