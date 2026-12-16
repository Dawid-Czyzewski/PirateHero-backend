<?php

declare(strict_types=1);

namespace App\Quest\Presentation\Api;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\OpenApi\Model\Response as OpenApiResponse;
use App\Quest\Application\Command\ClaimQuest\ClaimQuestView;
use App\Quest\Application\Query\GetQuestBoard\QuestBoardView;
use App\Quest\Application\Reward\QuestItemReward;
use App\Quest\Presentation\Api\State\ClaimQuestProcessor;

/**
 * @phpstan-import-type QuestOfferView from QuestBoardView
 * @phpstan-import-type ActiveQuestView from QuestBoardView
 * @phpstan-import-type QuestEnergyView from QuestBoardView
 * @phpstan-import-type QuestItemView from QuestItemReward
 */
#[ApiResource(
    shortName: 'QuestClaim',
    operations: [
        new Post(
            uriTemplate: '/me/quests/claim',
            status: 200,
            description: 'Claims the finished quest: awards its experience, onions (with a possible level-up) and the item, which lands in the first free backpack place (backpackIndex), then rolls three new offers.',
            openapi: new OpenApiOperation(responses: [
                '401' => new OpenApiResponse('Missing or invalid JWT.'),
                '404' => new OpenApiResponse('Character not found (code character_not_found).'),
                '409' => new OpenApiResponse('No active quest, it is still in progress or the backpack has no place for the item (codes quest_not_active, quest_in_progress, backpack_full).'),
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
     * @param array{experience: int, onions: int, item: QuestItemView|null, backpackIndex: int|null}                               $reward
     * @param array{before: int, after: int}                                                                                       $level
     * @param array{offers: list<QuestOfferView>, active: ActiveQuestView|null, energy: QuestEnergyView, categories: list<string>} $quests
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
