<?php

declare(strict_types=1);

namespace App\Character\Presentation\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Character\Application\Command\RerollShop\RerollShopCommand;
use App\Character\Application\Command\RerollShop\RerollShopHandler;
use App\Character\Application\Query\GetShopOffer\GetShopOfferHandler;
use App\Character\Application\Query\GetShopOffer\GetShopOfferQuery;
use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Domain\Exception\InsufficientGoldTeeth;
use App\Character\Presentation\Api\ShopOfferResource;
use App\Shared\Application\Security\CurrentUser;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * @implements ProcessorInterface<null, ShopOfferResource>
 */
final readonly class RerollShopProcessor implements ProcessorInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private RerollShopHandler $rerollShop,
        private GetShopOfferHandler $getShopOffer,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ShopOfferResource
    {
        $userId = ($this->currentUser->userId() ?? throw new AccessDeniedException())->toString();

        try {
            ($this->rerollShop)(new RerollShopCommand($userId));
        } catch (CharacterNotFound|InsufficientGoldTeeth $error) {
            throw ItemHttpErrors::of($error);
        }

        return ShopOfferResource::fromView(($this->getShopOffer)(new GetShopOfferQuery($userId)));
    }
}
