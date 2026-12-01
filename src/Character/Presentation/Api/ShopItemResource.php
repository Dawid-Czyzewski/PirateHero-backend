<?php

declare(strict_types=1);

namespace App\Character\Presentation\Api;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\OpenApi\Model\Response as OpenApiResponse;
use App\Character\Presentation\Api\Output\ItemOutput;
use App\Character\Presentation\Api\State\ShopItemCollectionProvider;

#[ApiResource(
    shortName: 'ShopItem',
    operations: [
        new GetCollection(
            uriTemplate: '/shop',
            paginationEnabled: false,
            description: 'Lists the 12 items the shop sells for onions.',
            openapi: new OpenApiOperation(responses: [
                '401' => new OpenApiResponse('Missing or invalid JWT.'),
            ]),
            security: "is_granted('ROLE_USER')",
            output: ItemOutput::class,
            provider: ShopItemCollectionProvider::class,
        ),
    ],
)]
final class ShopItemResource
{
}
