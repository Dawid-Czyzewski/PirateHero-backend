<?php

declare(strict_types=1);

namespace App\Character\Domain\Model;

use App\Character\Domain\Exception\ItemNotFound;
use App\Shared\Domain\Random\RandomIntProvider;

final readonly class ShopOffer
{
    /**
     * @param list<Item|null> $tiles
     */
    private function __construct(
        private int $serial,
        private int $level,
        private ?\DateTimeImmutable $lastFreeRerollAt,
        private array $tiles,
    ) {
    }

    public static function none(): self
    {
        return new self(0, 0, null, []);
    }

    public function restocked(int $level, RandomIntProvider $random, ?\DateTimeImmutable $freeRerollAt = null): self
    {
        $serial = $this->serial + 1;
        $tiles = [];
        for ($tile = 1; $tile <= InventoryBalance::SHOP_TILES; ++$tile) {
            $slot = Slot::cases()[$random->between(0, \count(Slot::cases()) - 1)];
            $tiles[] = Item::forLevel(\sprintf('%d-%d', $serial, $tile), $slot, self::rollTier($random), $level);
        }

        return new self($serial, $level, $freeRerollAt ?? $this->lastFreeRerollAt, $tiles);
    }

    public function isStaleFor(int $level): bool
    {
        return $level !== $this->level || InventoryBalance::SHOP_TILES !== \count($this->tiles);
    }

    public function freeRerollInSeconds(\DateTimeImmutable $now): int
    {
        if (null === $this->lastFreeRerollAt) {
            return 0;
        }

        return max(0, InventoryBalance::FREE_REROLL_SECONDS - ($now->getTimestamp() - $this->lastFreeRerollAt->getTimestamp()));
    }

    public function item(string $itemId): Item
    {
        foreach ($this->tiles as $item) {
            if (null !== $item && $item->id === $itemId) {
                return $item;
            }
        }

        throw ItemNotFound::withId($itemId);
    }

    public function without(string $itemId): self
    {
        $this->item($itemId);
        $tiles = array_map(static fn (?Item $item): ?Item => $item?->id === $itemId ? null : $item, $this->tiles);

        return new self($this->serial, $this->level, $this->lastFreeRerollAt, $tiles);
    }

    /**
     * @return list<Item|null>
     */
    public function tiles(): array
    {
        return $this->tiles;
    }

    /**
     * @param array{serial: int, level: int, lastFreeRerollAt?: string|null, tiles: list<array{id: string, slot: string, tier: int, level: int}|null>} $data
     */
    public static function fromArray(array $data): self
    {
        $lastFreeRerollAt = $data['lastFreeRerollAt'] ?? null;

        return new self(
            $data['serial'],
            $data['level'],
            null === $lastFreeRerollAt ? null : new \DateTimeImmutable($lastFreeRerollAt),
            array_map(static fn (?array $item): ?Item => null === $item ? null : Item::fromArray($item), $data['tiles']),
        );
    }

    /**
     * @return array{serial: int, level: int, lastFreeRerollAt: string|null, tiles: list<array{id: string, slot: string, tier: int, level: int}|null>}
     */
    public function toArray(): array
    {
        return [
            'serial' => $this->serial,
            'level' => $this->level,
            'lastFreeRerollAt' => $this->lastFreeRerollAt?->format(\DateTimeInterface::ATOM),
            'tiles' => array_map(static fn (?Item $item): ?array => $item?->toArray(), $this->tiles),
        ];
    }

    private static function rollTier(RandomIntProvider $random): int
    {
        $roll = $random->between(1, 100);
        foreach (InventoryBalance::TIER_CHANCE_PERCENT as $tier => $chance) {
            if ($roll <= $chance) {
                return $tier;
            }
            $roll -= $chance;
        }

        return array_key_last(InventoryBalance::TIER_CHANCE_PERCENT);
    }
}
