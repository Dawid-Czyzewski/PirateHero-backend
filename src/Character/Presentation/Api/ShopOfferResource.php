<?php

declare(strict_types=1);

namespace App\Character\Presentation\Api;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\OpenApi\Model\Response as OpenApiResponse;
use App\Character\Application\Query\GetShopOffer\ShopOfferView;
use App\Character\Presentation\Api\Output\ItemOutput;
use App\Character\Presentation\Api\State\RerollShopProcessor;
use App\Character\Presentation\Api\State\ShopOfferProvider;

#[ApiResource(
    shortName: 'ShopOffer',
    operations: [
        new Get(
            uriTemplate: '/me/shop',
            description: 'Returns the six shop tiles generated for the level of the authenticated player; the offer restocks after a level-up and every 4 hours.',
            openapi: new OpenApiOperation(responses: [
                '401' => new OpenApiResponse('Missing or invalid JWT.'),
                '404' => new OpenApiResponse('Character not found.'),
            ]),
            security: "is_granted('ROLE_USER')",
            provider: ShopOfferProvider::class,
        ),
        new Post(
            uriTemplate: '/me/shop/reroll',
            status: 200,
            description: 'Restocks the shop for one gold tooth and returns the new offer.',
            openapi: new OpenApiOperation(responses: [
                '401' => new OpenApiResponse('Missing or invalid JWT.'),
                '404' => new OpenApiResponse('Character not found.'),
                '409' => new OpenApiResponse('Not enough gold teeth.'),
            ]),
            security: "is_granted('ROLE_USER')",
            input: false,
            processor: RerollShopProcessor::class,
        ),
    ],
    normalizationContext: ['skip_null_values' => false],
)]
final class ShopOfferResource
{
    /**
     * @param list<ItemOutput|null> $tiles
     */
    public function __construct(
        public array $tiles,
        public int $secondsToRestock,
        public int $rerollCost,
    ) {
    }

    public static function fromView(ShopOfferView $view): self
    {
        return new self(array_map(ItemOutput::fromNullableView(...), $view->tiles), $view->secondsToRestock, $view->rerollCost);
    }
}
