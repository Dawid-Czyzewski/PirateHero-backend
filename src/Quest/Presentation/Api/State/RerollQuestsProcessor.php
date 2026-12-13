<?php

declare(strict_types=1);

namespace App\Quest\Presentation\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Domain\Exception\InsufficientGoldTeeth;
use App\Quest\Application\Command\RerollQuests\RerollQuestsCommand;
use App\Quest\Application\Command\RerollQuests\RerollQuestsHandler;
use App\Quest\Domain\Exception\QuestAlreadyActive;
use App\Quest\Presentation\Api\Error\QuestHttpErrors;
use App\Quest\Presentation\Api\QuestBoardResource;
use App\Shared\Application\Security\CurrentUser;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * @implements ProcessorInterface<null, QuestBoardResource>
 */
final readonly class RerollQuestsProcessor implements ProcessorInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private RerollQuestsHandler $rerollQuests,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): QuestBoardResource
    {
        $userId = ($this->currentUser->userId() ?? throw new AccessDeniedException())->toString();

        try {
            return QuestBoardResource::fromView(($this->rerollQuests)(new RerollQuestsCommand($userId)));
        } catch (CharacterNotFound|QuestAlreadyActive|InsufficientGoldTeeth $error) {
            throw QuestHttpErrors::of($error);
        }
    }
}
