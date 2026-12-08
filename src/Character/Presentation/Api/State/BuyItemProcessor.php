<?php

declare(strict_types=1);

namespace App\Character\Presentation\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Character\Application\Command\BuyItem\BuyItemCommand;
use App\Character\Application\Command\BuyItem\BuyItemHandler;
use App\Character\Application\Query\GetMyCharacter\GetMyCharacterHandler;
use App\Character\Application\Query\GetMyCharacter\GetMyCharacterQuery;
use App\Character\Domain\Exception\BackpackFull;
use App\Character\Domain\Exception\BackpackPlaceOccupied;
use App\Character\Domain\Exception\BackpackPlaceOutOfRange;
use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Domain\Exception\InsufficientOnions;
use App\Character\Domain\Exception\ItemNotFound;
use App\Character\Domain\Exception\SlotMismatch;
use App\Character\Presentation\Api\CharacterResource;
use App\Character\Presentation\Api\PurchaseInput;
use App\Shared\Application\Security\CurrentUser;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * @implements ProcessorInterface<PurchaseInput, CharacterResource>
 */
final readonly class BuyItemProcessor implements ProcessorInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private BuyItemHandler $handler,
        private GetMyCharacterHandler $getMyCharacter,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): CharacterResource
    {
        $userId = ($this->currentUser->userId() ?? throw new AccessDeniedException())->toString();

        try {
            ($this->handler)(new BuyItemCommand($userId, $data->itemId(), $data->target()));
        } catch (CharacterNotFound|ItemNotFound|InsufficientOnions|BackpackFull|BackpackPlaceOccupied|BackpackPlaceOutOfRange|SlotMismatch $error) {
            throw ItemHttpErrors::of($error);
        }

        return CharacterResource::fromView(($this->getMyCharacter)(new GetMyCharacterQuery($userId)));
    }
}
