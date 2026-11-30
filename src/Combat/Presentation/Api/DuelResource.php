<?php

declare(strict_types=1);

namespace App\Combat\Presentation\Api;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\OpenApi\Model\Response as OpenApiResponse;
use App\Combat\Application\Command\Duel\DuelView;
use App\Combat\Presentation\Api\State\DuelProcessor;

#[ApiResource(
    shortName: 'Duel',
    operations: [
        new Post(
            uriTemplate: '/me/duels',
            status: 200,
            description: 'Duels another player for one fight point and awards experience, onions and medals.',
            openapi: new OpenApiOperation(responses: [
                '401' => new OpenApiResponse('Missing or invalid JWT.'),
                '404' => new OpenApiResponse('Character or opponent not found.'),
                '409' => new OpenApiResponse('Not enough fight points or rematch too soon.'),
                '422' => new OpenApiResponse('Invalid opponent id or a duel with oneself.'),
            ]),
            security: "is_granted('ROLE_USER')",
            input: DuelInput::class,
            processor: DuelProcessor::class,
        ),
    ],
    normalizationContext: ['skip_null_values' => false],
)]
final readonly class DuelResource
{
    /**
     * @param array{name: string, level: int, strength: int, endurance: int, technique: int, charisma: int, maxHp: int}                                                                                                    $attacker
     * @param array{id: string, look: array{face: int, hair: int, beard: int, skin: int, tattoo: int}, fighter: array{name: string, level: int, strength: int, endurance: int, technique: int, charisma: int, maxHp: int}} $defender
     * @param list<array{number: int, striker: string, damage: int, attackerHp: int, defenderHp: int}>                                                                                                                     $rounds
     * @param array{experience: int, onions: int, medals: int}                                                                                                                                                             $reward
     * @param array{before: int, after: int}                                                                                                                                                                               $level
     * @param array{before: int, after: int}                                                                                                                                                                               $medals
     */
    public function __construct(
        public array $attacker,
        public array $defender,
        public string $winner,
        public bool $knockout,
        public array $rounds,
        public array $reward,
        public array $level,
        public array $medals,
        public int $fightPointCost,
    ) {
    }

    public static function fromView(DuelView $view): self
    {
        return new self(
            $view->attacker,
            $view->defender,
            $view->result['winner'],
            $view->result['knockout'],
            $view->result['rounds'],
            $view->reward,
            $view->level,
            $view->medals,
            $view->fightPointCost,
        );
    }
}
