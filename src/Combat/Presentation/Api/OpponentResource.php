<?php

declare(strict_types=1);

namespace App\Combat\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\OpenApi\Model\Response as OpenApiResponse;
use App\Character\Presentation\Api\Output\CharacterAppearance;
use App\Character\Presentation\Api\Output\CharacterStats;
use App\Combat\Application\Query\ListOpponents\OpponentView;
use App\Combat\Presentation\Api\State\OpponentCollectionProvider;

#[ApiResource(
    shortName: 'Opponent',
    operations: [
        new GetCollection(
            uriTemplate: '/me/opponents',
            paginationEnabled: false,
            description: 'Lists other players close in level and medals that the authenticated player can duel.',
            openapi: new OpenApiOperation(responses: [
                '401' => new OpenApiResponse('Missing or invalid JWT.'),
                '404' => new OpenApiResponse('Character not found.'),
            ]),
            security: "is_granted('ROLE_USER')",
            provider: OpponentCollectionProvider::class,
        ),
    ],
)]
final class OpponentResource
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public string $nick,
        public int $level,
        public int $medals,
        public int $maxHp,
        public CharacterStats $stats,
        public CharacterAppearance $look,
    ) {
    }

    public static function fromView(OpponentView $view): self
    {
        return new self(
            $view->id,
            $view->nick,
            $view->level,
            $view->medals,
            $view->maxHp,
            new CharacterStats(...$view->stats),
            new CharacterAppearance(...$view->look),
        );
    }
}
