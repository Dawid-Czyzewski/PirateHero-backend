<?php

declare(strict_types=1);

namespace App\Quest\Presentation\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Domain\Exception\InsufficientGoldTeeth;
use App\Quest\Application\Command\SpeedUpQuest\SpeedUpQuestCommand;
use App\Quest\Application\Command\SpeedUpQuest\SpeedUpQuestHandler;
use App\Quest\Domain\Exception\NoActiveQuest;
use App\Quest\Domain\Exception\QuestAlreadyFinished;
use App\Quest\Presentation\Api\Error\QuestHttpErrors;
use App\Quest\Presentation\Api\QuestBoardResource;
use App\Shared\Application\Security\CurrentUser;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * @implements ProcessorInterface<null, QuestBoardResource>
 */
final readonly class SpeedUpQuestProcessor implements ProcessorInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private SpeedUpQuestHandler $speedUpQuest,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): QuestBoardResource
    {
        $userId = ($this->currentUser->userId() ?? throw new AccessDeniedException())->toString();

        try {
            return QuestBoardResource::fromView(($this->speedUpQuest)(new SpeedUpQuestCommand($userId)));
        } catch (CharacterNotFound|NoActiveQuest|QuestAlreadyFinished|InsufficientGoldTeeth $error) {
            throw QuestHttpErrors::of($error);
        }
    }
}
