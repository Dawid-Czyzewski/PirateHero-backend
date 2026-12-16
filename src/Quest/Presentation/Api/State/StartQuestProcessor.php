<?php

declare(strict_types=1);

namespace App\Quest\Presentation\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Domain\Exception\InsufficientQuestEnergy;
use App\Quest\Application\Command\StartQuest\StartQuestHandler;
use App\Quest\Domain\Exception\QuestAlreadyActive;
use App\Quest\Domain\Exception\QuestOfferNotFound;
use App\Quest\Presentation\Api\Error\QuestHttpErrors;
use App\Quest\Presentation\Api\QuestBoardResource;
use App\Quest\Presentation\Api\QuestStartInput;
use App\Shared\Application\Security\CurrentUser;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * @implements ProcessorInterface<QuestStartInput, QuestBoardResource>
 */
final readonly class StartQuestProcessor implements ProcessorInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private StartQuestHandler $startQuest,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): QuestBoardResource
    {
        $userId = ($this->currentUser->userId() ?? throw new AccessDeniedException())->toString();

        try {
            return QuestBoardResource::fromView(($this->startQuest)($data->toCommand($userId)));
        } catch (CharacterNotFound|QuestAlreadyActive|QuestOfferNotFound|InsufficientQuestEnergy $error) {
            throw QuestHttpErrors::of($error);
        }
    }
}
