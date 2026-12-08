<?php

declare(strict_types=1);

namespace App\Character\Presentation\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Character\Application\Command\UnequipItem\UnequipItemCommand;
use App\Character\Application\Command\UnequipItem\UnequipItemHandler;
use App\Character\Application\Query\GetMyCharacter\GetMyCharacterHandler;
use App\Character\Application\Query\GetMyCharacter\GetMyCharacterQuery;
use App\Character\Domain\Exception\BackpackFull;
use App\Character\Domain\Exception\BackpackPlaceOccupied;
use App\Character\Domain\Exception\BackpackPlaceOutOfRange;
use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Domain\Exception\SlotEmpty;
use App\Character\Presentation\Api\CharacterResource;
use App\Character\Presentation\Api\UnequipInput;
use App\Shared\Application\Security\CurrentUser;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * @implements ProcessorInterface<UnequipInput, CharacterResource>
 */
final readonly class UnequipItemProcessor implements ProcessorInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private UnequipItemHandler $handler,
        private GetMyCharacterHandler $getMyCharacter,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): CharacterResource
    {
        $userId = ($this->currentUser->userId() ?? throw new AccessDeniedException())->toString();

        try {
            ($this->handler)(new UnequipItemCommand($userId, $data->slot(), $data->backpackIndex()));
        } catch (CharacterNotFound|SlotEmpty|BackpackFull|BackpackPlaceOccupied|BackpackPlaceOutOfRange $error) {
            throw ItemHttpErrors::of($error);
        }

        return CharacterResource::fromView(($this->getMyCharacter)(new GetMyCharacterQuery($userId)));
    }
}
