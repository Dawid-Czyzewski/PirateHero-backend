<?php

declare(strict_types=1);

namespace App\Character\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\OpenApi\Model\Response as OpenApiResponse;
use App\Character\Presentation\Api\State\SaleProcessor;

#[ApiResource(
    shortName: 'Sale',
    operations: [
        new Post(
            uriTemplate: '/me/inventory/sales',
            status: 200,
            description: 'Sells an item from a backpack place or a worn slot for 25% of its price (at least 1 onion) and returns the updated character with the earned onions.',
            openapi: new OpenApiOperation(responses: [
                '401' => new OpenApiResponse('Missing or invalid JWT.'),
                '404' => new OpenApiResponse('The backpack place or slot is empty.'),
                '409' => new OpenApiResponse('Character not created yet.'),
                '422' => new OpenApiResponse('Invalid source.'),
            ]),
            security: "is_granted('ROLE_USER')",
            input: SaleInput::class,
            processor: SaleProcessor::class,
        ),
    ],
    normalizationContext: ['skip_null_values' => false],
)]
final readonly class SaleResource
{
    public function __construct(
        #[ApiProperty(readableLink: true)]
        public CharacterResource $character,
        public int $earned,
    ) {
    }
}
