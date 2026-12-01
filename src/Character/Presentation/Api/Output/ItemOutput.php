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
        public string $name,
        public ItemBonus $bonus,
        public int $requiredLevel,
        public int $price,
    ) {
    }

    public static function fromView(ItemView $view): self
    {
        return new self($view->id, $view->slot, $view->tier, $view->name, new ItemBonus(...$view->bonus), $view->requiredLevel, $view->price);
    }

    public static function fromNullableView(?ItemView $view): ?self
    {
        return null === $view ? null : self::fromView($view);
    }
}
