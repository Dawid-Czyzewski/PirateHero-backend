<?php

declare(strict_types=1);

namespace App\Character\Presentation\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Character\Application\Command\EquipItem\EquipItemCommand;
use App\Character\Application\Command\EquipItem\EquipItemHandler;
use App\Character\Application\Query\GetMyCharacter\GetMyCharacterHandler;
use App\Character\Application\Query\GetMyCharacter\GetMyCharacterQuery;
use App\Character\Domain\Exception\BackpackPlaceOutOfRange;
use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Domain\Exception\ItemNotInBackpack;
use App\Character\Presentation\Api\CharacterResource;
use App\Character\Presentation\Api\EquipInput;
use App\Shared\Application\Security\CurrentUser;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * @implements ProcessorInterface<EquipInput, CharacterResource>
 */
final readonly class EquipItemProcessor implements ProcessorInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private EquipItemHandler $handler,
        private GetMyCharacterHandler $getMyCharacter,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): CharacterResource
    {
        $userId = ($this->currentUser->userId() ?? throw new AccessDeniedException())->toString();

        try {
            ($this->handler)(new EquipItemCommand($userId, $data->backpackIndex()));
        } catch (CharacterNotFound|ItemNotInBackpack|BackpackPlaceOutOfRange $error) {
            throw ItemHttpErrors::of($error);
        }

        return CharacterResource::fromView(($this->getMyCharacter)(new GetMyCharacterQuery($userId)));
    }
}
