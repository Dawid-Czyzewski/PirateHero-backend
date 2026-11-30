<?php

declare(strict_types=1);

namespace App\Combat\Presentation\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Character\Domain\Exception\CharacterNotFound;
use App\Combat\Application\Query\ListOpponents\ListOpponentsHandler;
use App\Combat\Application\Query\ListOpponents\ListOpponentsQuery;
use App\Combat\Presentation\Api\OpponentResource;
use App\Shared\Application\Security\CurrentUser;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * @implements ProviderInterface<OpponentResource>
 */
final readonly class OpponentCollectionProvider implements ProviderInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private ListOpponentsHandler $listOpponents,
    ) {
    }

    /**
     * @return list<OpponentResource>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $userId = $this->currentUser->userId() ?? throw new AccessDeniedException();

        try {
            return array_map(OpponentResource::fromView(...), ($this->listOpponents)(new ListOpponentsQuery($userId->toString())));
        } catch (CharacterNotFound) {
            throw new NotFoundHttpException('Character not found.');
        }
    }
}
