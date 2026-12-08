<?php

declare(strict_types=1);

namespace App\Character\Domain\Model;

use App\Character\Domain\Exception\BackpackFull;
use App\Character\Domain\Exception\BackpackPlaceOccupied;
use App\Character\Domain\Exception\BackpackPlaceOutOfRange;
use App\Character\Domain\Exception\ItemNotInBackpack;

final readonly class Backpack
{
    /**
     * @param list<Item|null> $places
     */
    private function __construct(private array $places)
    {
    }

    public static function empty(): self
    {
        return new self(array_fill(0, InventoryBalance::BACKPACK_CAPACITY, null));
    }

    /**
     * @param list<array{id: string, slot: string, tier: int, level: int}|null> $data
     */
    public static function fromArray(array $data): self
    {
        if (\count($data) > InventoryBalance::BACKPACK_CAPACITY) {
            throw BackpackFull::withCapacity(InventoryBalance::BACKPACK_CAPACITY);
        }
        $places = array_map(static fn (?array $item): ?Item => null === $item ? null : Item::fromArray($item), $data);

        return new self(array_pad($places, InventoryBalance::BACKPACK_CAPACITY, null));
    }

    public function at(int $index): ?Item
    {
        return $this->places[self::checked($index)];
    }

    public function itemAt(int $index): Item
    {
        return $this->at($index) ?? throw ItemNotInBackpack::atIndex($index);
    }

    public function firstFreePlace(): int
    {
        $index = array_search(null, $this->places, true);

        return \is_int($index) ? $index : throw BackpackFull::withCapacity(InventoryBalance::BACKPACK_CAPACITY);
    }

    public function add(Item $item): self
    {
        return $this->placeAt($this->firstFreePlace(), $item);
    }

    public function placeAt(int $index, Item $item): self
    {
        if (null !== $this->at($index)) {
            throw BackpackPlaceOccupied::at($index);
        }

        return $this->replacedAt($index, $item);
    }

    public function takeAt(int $index): self
    {
        $this->itemAt($index);

        return $this->replacedAt($index, null);
    }

    public function replacedAt(int $index, ?Item $item): self
    {
        $target = self::checked($index);

        return new self(array_map(static fn (?Item $place, int $at): ?Item => $at === $target ? $item : $place, $this->places, array_keys($this->places)));
    }

    public function move(int $from, int $to): self
    {
        $moved = $this->itemAt($from);
        $target = $this->at($to);
        if ($from === $to) {
            return $this;
        }

        return $this->replacedAt($from, $target)->replacedAt($to, $moved);
    }

    /**
     * @return list<Item|null>
     */
    public function places(): array
    {
        return $this->places;
    }

    /**
     * @return list<Item>
     */
    public function items(): array
    {
        return array_values(array_filter($this->places, static fn (?Item $item): bool => null !== $item));
    }

    /**
     * @return list<array{id: string, slot: string, tier: int, level: int}|null>
     */
    public function toArray(): array
    {
        return array_map(static fn (?Item $item): ?array => $item?->toArray(), $this->places);
    }

    private static function checked(int $index): int
    {
        if ($index < 0 || $index >= InventoryBalance::BACKPACK_CAPACITY) {
            throw BackpackPlaceOutOfRange::at($index, InventoryBalance::BACKPACK_CAPACITY);
        }

        return $index;
    }
}
