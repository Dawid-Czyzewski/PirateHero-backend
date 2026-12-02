<?php

declare(strict_types=1);

namespace App\Character\Application\Query\GetShopOffer;

use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Domain\Repository\CharacterRepository;
use App\Shared\Domain\Model\UserId;
use App\Shared\Domain\Random\RandomIntProvider;
use Psr\Clock\ClockInterface;

final readonly class GetShopOfferHandler
{
    public function __construct(
        private CharacterRepository $characters,
        private RandomIntProvider $random,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws CharacterNotFound
     */
    public function __invoke(GetShopOfferQuery $query): ShopOfferView
    {
        $now = $this->clock->now();
        $userId = UserId::fromString($query->userId);
        $character = $this->characters->ofUserId($userId) ?? throw CharacterNotFound::forUser($userId);

        $character->restockShopIfStale($now, $this->random);
        $this->characters->save($character);

        return ShopOfferView::fromOffer($character->shopOffer(), $now);
    }
}
