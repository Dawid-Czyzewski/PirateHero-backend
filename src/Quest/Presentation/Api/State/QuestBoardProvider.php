<?php

declare(strict_types=1);

namespace App\Quest\Presentation\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Character\Domain\Exception\CharacterNotFound;
use App\Quest\Application\Query\GetQuestBoard\GetQuestBoardHandler;
use App\Quest\Application\Query\GetQuestBoard\GetQuestBoardQuery;
use App\Quest\Presentation\Api\Error\QuestHttpErrors;
use App\Quest\Presentation\Api\QuestBoardResource;
use App\Shared\Application\Security\CurrentUser;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * @implements ProviderInterface<QuestBoardResource>
 */
final readonly class QuestBoardProvider implements ProviderInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private GetQuestBoardHandler $getQuestBoard,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): QuestBoardResource
    {
        $userId = $this->currentUser->userId() ?? throw new AccessDeniedException();

        try {
            return QuestBoardResource::fromView(($this->getQuestBoard)(new GetQuestBoardQuery($userId->toString())));
        } catch (CharacterNotFound $error) {
            throw QuestHttpErrors::of($error);
        }
    }
}
