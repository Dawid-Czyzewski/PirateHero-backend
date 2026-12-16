<?php

declare(strict_types=1);

namespace App\Quest\Application\Reward;

use App\Character\Application\Item\ItemView;
use App\Character\Domain\Model\Item;
use App\Character\Domain\Model\Slot;
use App\Quest\Domain\Model\QuestOffer;

/**
 * @phpstan-type QuestItemView array{id: string, slot: string, tier: int, level: int, name: string, bonus: array{stat: string, value: int}, price: int, sellPrice: int}
 */
final class QuestItemReward
{
    private function __construct()
    {
    }

    public static function of(QuestOffer $offer): ?Item
    {
        $item = $offer->reward->item;

        return null === $item ? null : Item::forLevel(\sprintf('quest-%s', $offer->id), Slot::from($item->slot), $item->tier, $item->level);
    }

    /**
     * @return QuestItemView|null
     */
    public static function viewOf(QuestOffer $offer): ?array
    {
        $item = self::of($offer);
        if (null === $item) {
            return null;
        }
        $view = ItemView::fromItem($item);

        return [
            'id' => $view->id,
            'slot' => $view->slot,
            'tier' => $view->tier,
            'level' => $view->level,
            'name' => $view->name,
            'bonus' => $view->bonus,
            'price' => $view->price,
            'sellPrice' => $view->sellPrice,
        ];
    }
}
