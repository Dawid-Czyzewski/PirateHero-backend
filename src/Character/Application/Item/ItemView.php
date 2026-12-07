<?php

declare(strict_types=1);

namespace App\Character\Application\Item;

use App\Character\Domain\Model\Item;

final readonly class ItemView
{
    /**
     * @param array{stat: string, value: int} $bonus
     */
    public function __construct(
        public string $id,
        public string $slot,
        public int $tier,
        public int $level,
        public string $name,
        public array $bonus,
        public int $price,
        public int $sellPrice,
    ) {
    }

    public static function fromItem(Item $item): self
    {
        return new self(
            $item->id,
            $item->slot->value,
            $item->tier,
            $item->level,
            $item->name,
            ['stat' => $item->bonusStat->value, 'value' => $item->bonusValue],
            $item->price,
            $item->sellPrice,
        );
    }

    public static function fromNullableItem(?Item $item): ?self
    {
        return null === $item ? null : self::fromItem($item);
    }
}
