<?php

declare(strict_types=1);

namespace App\Quest\Presentation\Api;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\OpenApi\Model\Response as OpenApiResponse;
use App\Quest\Application\Command\ClaimQuest\ClaimQuestView;
use App\Quest\Presentation\Api\State\ClaimQuestProcessor;

#[ApiResource(
    shortName: 'QuestClaim',
    operations: [
        new Post(
            uriTemplate: '/me/quests/claim',
            status: 200,
            description: 'Claims the finished quest: awards its experience and onions (with a possible level-up) and rolls three new offers.',
            openapi: new OpenApiOperation(responses: [
                '401' => new OpenApiResponse('Missing or invalid JWT.'),
                '404' => new OpenApiResponse('Character not found (code character_not_found).'),
                '409' => new OpenApiResponse('No active quest or it is still in progress (codes quest_not_active, quest_in_progress).'),
            ]),
            security: "is_granted('ROLE_USER')",
            input: false,
            processor: ClaimQuestProcessor::class,
        ),
    ],
    normalizationContext: ['skip_null_values' => false],
)]
final readonly class QuestClaimResource
{
    /**
     * @param array{experience: int, onions: int}                                                                                                                                                                                                                                                                                                                                                                                                                   $reward
     * @param array{before: int, after: int}                                                                                                                                                                                                                                                                                                                                                                                                                        $level
     * @param array{offers: list<array{id: string, category: string, length: string, title: string, durationSeconds: int, reward: array{experience: int, onions: int}}>, active: array{id: string, category: string, length: string, title: string, durationSeconds: int, reward: array{experience: int, onions: int}, startedAt: string, endsAt: string, remainingSeconds: int, claimable: bool}|null, categories: list<string>, rerollCost: int, canReroll: bool} $quests
     */
    public function __construct(
        public array $reward,
        public array $level,
        public array $quests,
    ) {
    }

    public static function fromView(ClaimQuestView $view): self
    {
        return new self($view->reward, $view->level, $view->quests->toArray());
    }
}
