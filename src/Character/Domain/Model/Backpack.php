<?php

declare(strict_types=1);

namespace App\Character\Domain\Model;

use App\Character\Domain\Exception\BackpackFull;
use App\Character\Domain\Exception\ItemNotInBackpack;

final readonly class Backpack
{
    public const CAPACITY = 16;

    /**
     * @param list<string> $itemIds
     */
    private function __construct(private array $itemIds)
    {
    }

    public static function empty(): self
    {
        return new self([]);
    }

    /**
     * @param list<string> $itemIds
     */
    public static function fromArray(array $itemIds): self
    {
        return new self($itemIds);
    }

    public function add(string $itemId): self
    {
        if (\count($this->itemIds) >= self::CAPACITY) {
            throw BackpackFull::withCapacity(self::CAPACITY);
        }

        return new self([...$this->itemIds, $itemId]);
    }

    public function remove(string $itemId): self
    {
        $index = array_search($itemId, $this->itemIds, true);
        if (false === $index) {
            throw ItemNotInBackpack::withId($itemId);
        }
        $itemIds = $this->itemIds;
        array_splice($itemIds, $index, 1);

        return new self($itemIds);
    }

    /**
     * @return list<string>
     */
    public function itemIds(): array
    {
        return $this->itemIds;
    }
}
