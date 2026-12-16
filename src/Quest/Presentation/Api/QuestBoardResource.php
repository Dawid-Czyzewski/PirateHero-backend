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
use App\Quest\Presentation\Api\State\SpeedUpQuestProcessor;
use App\Quest\Presentation\Api\State\StartQuestProcessor;

/**
 * @phpstan-import-type QuestOfferView from QuestBoardView
 * @phpstan-import-type ActiveQuestView from QuestBoardView
 * @phpstan-import-type QuestEnergyView from QuestBoardView
 */
#[ApiResource(
    shortName: 'QuestBoard',
    operations: [
        new Get(
            uriTemplate: '/me/quests',
            description: 'Returns three quests rolled for the level of the authenticated player (one for experience, one for onions, one with an item), the quest energy and the active quest with the seconds left and the cost of speeding it up.',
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
            description: 'Starts one of the offered quests; it costs quest energy and ends after its duration measured by the server clock. The other offers stay on the board until the quest is claimed.',
            openapi: new OpenApiOperation(responses: [
                '401' => new OpenApiResponse('Missing or invalid JWT.'),
                '404' => new OpenApiResponse('Character or offer not found (codes character_not_found, quest_offer_not_found).'),
                '409' => new OpenApiResponse('Another quest is in progress or not enough quest energy (codes quest_active, not_enough_quest_energy).'),
                '422' => new OpenApiResponse('Missing offer id.'),
            ]),
            security: "is_granted('ROLE_USER')",
            input: QuestStartInput::class,
            processor: StartQuestProcessor::class,
        ),
        new Post(
            uriTemplate: '/me/quests/speedup',
            status: 200,
            description: 'Finishes the active quest at once for gold teeth: one for every started 10 minutes that are left. The reward still has to be claimed.',
            openapi: new OpenApiOperation(responses: [
                '401' => new OpenApiResponse('Missing or invalid JWT.'),
                '404' => new OpenApiResponse('Character not found (code character_not_found).'),
                '409' => new OpenApiResponse('No active quest, it is already finished or not enough gold teeth (codes quest_not_active, quest_already_finished, not_enough_gold_teeth).'),
            ]),
            security: "is_granted('ROLE_USER')",
            input: false,
            processor: SpeedUpQuestProcessor::class,
        ),
    ],
    normalizationContext: ['skip_null_values' => false],
)]
final readonly class QuestBoardResource
{
    /**
     * @param list<QuestOfferView> $offers
     * @param ActiveQuestView|null $active
     * @param QuestEnergyView      $energy
     * @param list<string>         $categories
     */
    public function __construct(
        public array $offers,
        public ?array $active,
        public array $energy,
        public array $categories,
    ) {
    }

    public static function fromView(QuestBoardView $view): self
    {
        return new self($view->offers, $view->active, $view->energy, $view->categories);
    }
}
