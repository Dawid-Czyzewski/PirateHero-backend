<?php

declare(strict_types=1);

namespace App\Quest\Presentation\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Character\Domain\Exception\BackpackFull;
use App\Character\Domain\Exception\CharacterNotFound;
use App\Quest\Application\Command\ClaimQuest\ClaimQuestCommand;
use App\Quest\Application\Command\ClaimQuest\ClaimQuestHandler;
use App\Quest\Domain\Exception\NoActiveQuest;
use App\Quest\Domain\Exception\QuestStillInProgress;
use App\Quest\Presentation\Api\Error\QuestHttpErrors;
use App\Quest\Presentation\Api\QuestClaimResource;
use App\Shared\Application\Security\CurrentUser;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * @implements ProcessorInterface<null, QuestClaimResource>
 */
final readonly class ClaimQuestProcessor implements ProcessorInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private ClaimQuestHandler $claimQuest,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): QuestClaimResource
    {
        $userId = ($this->currentUser->userId() ?? throw new AccessDeniedException())->toString();

        try {
            return QuestClaimResource::fromView(($this->claimQuest)(new ClaimQuestCommand($userId)));
        } catch (CharacterNotFound|NoActiveQuest|QuestStillInProgress|BackpackFull $error) {
            throw QuestHttpErrors::of($error);
        }
    }
}
