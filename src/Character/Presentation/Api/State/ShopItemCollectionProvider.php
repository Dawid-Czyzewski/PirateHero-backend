<?php

declare(strict_types=1);

namespace App\Character\Presentation\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Character\Application\Query\ListShopItems\ListShopItemsHandler;
use App\Character\Presentation\Api\Output\ItemOutput;

/**
 * @implements ProviderInterface<ItemOutput>
 */
final readonly class ShopItemCollectionProvider implements ProviderInterface
{
    public function __construct(private ListShopItemsHandler $listShopItems)
    {
    }

    /**
     * @return list<ItemOutput>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        return array_map(ItemOutput::fromView(...), ($this->listShopItems)());
    }
}
