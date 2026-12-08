<?php

declare(strict_types=1);

namespace App\Character\Presentation\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Character\Application\Command\SellItem\SellItemCommand;
use App\Character\Application\Command\SellItem\SellItemHandler;
use App\Character\Application\Query\GetMyCharacter\GetMyCharacterHandler;
use App\Character\Application\Query\GetMyCharacter\GetMyCharacterQuery;
use App\Character\Domain\Exception\BackpackPlaceOutOfRange;
use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Domain\Exception\ItemNotInBackpack;
use App\Character\Domain\Exception\SlotEmpty;
use App\Character\Presentation\Api\CharacterResource;
use App\Character\Presentation\Api\SaleInput;
use App\Character\Presentation\Api\SaleResource;
use App\Shared\Application\Security\CurrentUser;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * @implements ProcessorInterface<SaleInput, SaleResource>
 */
final readonly class SaleProcessor implements ProcessorInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private SellItemHandler $sellItem,
        private GetMyCharacterHandler $getMyCharacter,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): SaleResource
    {
        $userId = ($this->currentUser->userId() ?? throw new AccessDeniedException())->toString();

        try {
            $earned = ($this->sellItem)(new SellItemCommand($userId, $data->itemSource()));
        } catch (CharacterNotFound) {
            throw new ConflictHttpException(ItemHttpErrors::CREATE_CHARACTER_FIRST);
        } catch (ItemNotInBackpack) {
            throw new NotFoundHttpException(ItemHttpErrors::EMPTY_BACKPACK_PLACE);
        } catch (SlotEmpty) {
            throw new NotFoundHttpException(ItemHttpErrors::EMPTY_SLOT);
        } catch (BackpackPlaceOutOfRange $error) {
            throw ItemHttpErrors::of($error);
        }

        return new SaleResource(CharacterResource::fromView(($this->getMyCharacter)(new GetMyCharacterQuery($userId))), $earned);
    }
}
