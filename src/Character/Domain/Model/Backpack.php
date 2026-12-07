<?php

declare(strict_types=1);

namespace App\Character\Domain\Model;

use App\Character\Domain\Exception\BackpackFull;
use App\Character\Domain\Exception\ItemNotInBackpack;

final readonly class Backpack
{
    /**
     * @param list<Item> $items
     */
    private function __construct(private array $items)
    {
    }

    public static function empty(): self
    {
        return new self([]);
    }

    /**
     * @param list<array{id: string, slot: string, tier: int, level: int}> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(array_map(Item::fromArray(...), $data));
    }

    public function add(Item $item): self
    {
        if (\count($this->items) >= InventoryBalance::BACKPACK_CAPACITY) {
            throw BackpackFull::withCapacity(InventoryBalance::BACKPACK_CAPACITY);
        }

        return new self([...$this->items, $item]);
    }

    public function item(string $itemId): Item
    {
        foreach ($this->items as $item) {
            if ($item->id === $itemId) {
                return $item;
            }
        }

        throw ItemNotInBackpack::withId($itemId);
    }

    public function without(string $itemId): self
    {
        $this->item($itemId);

        return new self(array_values(array_filter($this->items, static fn (Item $item): bool => $item->id !== $itemId)));
    }

    public function itemAt(int $index): Item
    {
        return $this->items[$index] ?? throw ItemNotInBackpack::atIndex($index);
    }

    /**
     * @return list<Item>
     */
    public function items(): array
    {
        return $this->items;
    }

    /**
     * @return list<array{id: string, slot: string, tier: int, level: int}>
     */
    public function toArray(): array
    {
        return array_map(static fn (Item $item): array => $item->toArray(), $this->items);
    }
}
