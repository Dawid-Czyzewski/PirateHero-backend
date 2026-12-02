<?php

declare(strict_types=1);

namespace App\Character\Domain\Model;

final readonly class Equipment
{
    /**
     * @param array<string, Item|null> $items
     */
    private function __construct(private array $items)
    {
    }

    public static function empty(): self
    {
        return new self(array_fill_keys(Slot::values(), null));
    }

    /**
     * @param array<string, array{id: string, slot: string, tier: int, level: int}|null> $data
     */
    public static function fromArray(array $data): self
    {
        $equipment = self::empty();
        foreach (Slot::cases() as $slot) {
            $item = $data[$slot->value] ?? null;
            $equipment = $equipment->with($slot, null === $item ? null : Item::fromArray($item));
        }

        return $equipment;
    }

    public function itemIn(Slot $slot): ?Item
    {
        return $this->items[$slot->value];
    }

    public function with(Slot $slot, ?Item $item): self
    {
        return new self([...$this->items, $slot->value => $item]);
    }

    /**
     * @return list<Item>
     */
    public function wornItems(): array
    {
        return array_values(array_filter($this->items, static fn (?Item $item): bool => null !== $item));
    }

    /**
     * @return array<string, array{id: string, slot: string, tier: int, level: int}|null>
     */
    public function toArray(): array
    {
        return array_map(static fn (?Item $item): ?array => $item?->toArray(), $this->items);
    }
}
