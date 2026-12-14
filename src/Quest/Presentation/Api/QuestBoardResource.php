<?php

declare(strict_types=1);

namespace App\Quest\Presentation\Api;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\OpenApi\Model\Response as OpenApiResponse;
use App\Quest\Application\Query\GetQuestBoard\QuestBoardView;
use App\Quest\Presentation\Api\State\QuestBoardProvider;
use App\Quest\Presentation\Api\State\RerollQuestsProcessor;
use App\Quest\Presentation\Api\State\StartQuestProcessor;

#[ApiResource(
    shortName: 'QuestBoard',
    operations: [
        new Get(
            uriTemplate: '/me/quests',
            description: 'Returns three timed quest offers (short, medium, long) rolled for the level of the authenticated player and the active quest with the seconds left.',
            openapi: new OpenApiOperation(responses: [
                '401' => new OpenApiResponse('Missing or invalid JWT.'),
                '404' => new OpenApiResponse('Character not found (code character_not_found).'),
            ]),
            security: "is_granted('ROLE_USER')",
            provider: QuestBoardProvider::class,
        ),
        new Post(
            uriTemplate: '/me/quests/start',
            status: 200,
            description: 'Starts one of the offered quests; it ends after its duration measured by the server clock and costs neither stamina nor fight points. The other offers stay on the board until the quest is claimed.',
            openapi: new OpenApiOperation(responses: [
                '401' => new OpenApiResponse('Missing or invalid JWT.'),
                '404' => new OpenApiResponse('Character or offer not found (codes character_not_found, quest_offer_not_found).'),
                '409' => new OpenApiResponse('Another quest is in progress (code quest_active).'),
                '422' => new OpenApiResponse('Missing offer id.'),
            ]),
            security: "is_granted('ROLE_USER')",
            input: QuestStartInput::class,
            processor: StartQuestProcessor::class,
        ),
        new Post(
            uriTemplate: '/me/quests/reroll',
            status: 200,
            description: 'Rolls three new quest offers for one gold tooth; not available while a quest is in progress.',
            openapi: new OpenApiOperation(responses: [
                '401' => new OpenApiResponse('Missing or invalid JWT.'),
                '404' => new OpenApiResponse('Character not found (code character_not_found).'),
                '409' => new OpenApiResponse('A quest is in progress or not enough gold teeth (codes quest_active, not_enough_gold_teeth).'),
            ]),
            security: "is_granted('ROLE_USER')",
            input: false,
            processor: RerollQuestsProcessor::class,
        ),
    ],
    normalizationContext: ['skip_null_values' => false],
)]
final readonly class QuestBoardResource
{
    /**
     * @param list<array{id: string, category: string, length: string, title: string, durationSeconds: int, reward: array{experience: int, onions: int}}>                                                                           $offers
     * @param array{id: string, category: string, length: string, title: string, durationSeconds: int, reward: array{experience: int, onions: int}, startedAt: string, endsAt: string, remainingSeconds: int, claimable: bool}|null $active
     * @param list<string>                                                                                                                                                                                                          $categories
     */
    public function __construct(
        public array $offers,
        public ?array $active,
        public array $categories,
        public int $rerollCost,
        public bool $canReroll,
    ) {
    }

    public static function fromView(QuestBoardView $view): self
    {
        return new self($view->offers, $view->active, $view->categories, $view->rerollCost, $view->canReroll);
    }
}
