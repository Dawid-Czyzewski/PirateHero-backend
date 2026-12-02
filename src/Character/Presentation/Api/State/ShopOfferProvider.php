<?php

declare(strict_types=1);

namespace App\Character\Presentation\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Character\Application\Query\GetShopOffer\GetShopOfferHandler;
use App\Character\Application\Query\GetShopOffer\GetShopOfferQuery;
use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Presentation\Api\ShopOfferResource;
use App\Shared\Application\Security\CurrentUser;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * @implements ProviderInterface<ShopOfferResource>
 */
final readonly class ShopOfferProvider implements ProviderInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private GetShopOfferHandler $getShopOffer,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ShopOfferResource
    {
        $userId = $this->currentUser->userId() ?? throw new AccessDeniedException();

        try {
            return ShopOfferResource::fromView(($this->getShopOffer)(new GetShopOfferQuery($userId->toString())));
        } catch (CharacterNotFound $error) {
            throw ItemHttpErrors::of($error);
        }
    }
}
