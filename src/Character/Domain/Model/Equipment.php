<?php

declare(strict_types=1);

namespace App\Character\Domain\Model;

final readonly class Equipment
{
    /**
     * @param array<string, string|null> $itemIds
     */
    private function __construct(private array $itemIds)
    {
    }

    public static function empty(): self
    {
        return new self(array_fill_keys(Slot::values(), null));
    }

    /**
     * @param array<string, string|null> $itemIds
     */
    public static function fromArray(array $itemIds): self
    {
        $equipment = self::empty();
        foreach (Slot::cases() as $slot) {
            $equipment = $equipment->with($slot, $itemIds[$slot->value] ?? null);
        }

        return $equipment;
    }

    public function itemIn(Slot $slot): ?string
    {
        return $this->itemIds[$slot->value];
    }

    public function with(Slot $slot, ?string $itemId): self
    {
        return new self([...$this->itemIds, $slot->value => $itemId]);
    }

    /**
     * @return list<string>
     */
    public function wornItemIds(): array
    {
        return array_values(array_filter($this->itemIds, static fn (?string $itemId): bool => null !== $itemId));
    }

    /**
     * @return array<string, string|null>
     */
    public function toArray(): array
    {
        return $this->itemIds;
    }
}
