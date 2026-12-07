<?php

declare(strict_types=1);

namespace App\Character\Presentation\Api\Output;

use App\Character\Application\Item\ItemView;

final readonly class ItemOutput
{
    public function __construct(
        public string $id,
        public string $slot,
        public int $tier,
        public int $level,
        public string $name,
        public ItemBonus $bonus,
        public int $price,
        public int $sellPrice,
    ) {
    }

    public static function fromView(ItemView $view): self
    {
        return new self($view->id, $view->slot, $view->tier, $view->level, $view->name, new ItemBonus(...$view->bonus), $view->price, $view->sellPrice);
    }

    public static function fromNullableView(?ItemView $view): ?self
    {
        return null === $view ? null : self::fromView($view);
    }
}
