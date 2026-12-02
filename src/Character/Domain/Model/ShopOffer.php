<?php

declare(strict_types=1);

namespace App\Character\Domain\Model;

use App\Character\Domain\Exception\ItemNotFound;
use App\Shared\Domain\Random\RandomIntProvider;

final readonly class ShopOffer
{
    public const TILES = 6;
    public const RESTOCK_SECONDS = 4 * 3600;
    public const REROLL_GOLD_TEETH = 1;
    public const TIER_CHANCE_PERCENT = [1 => 60, 2 => 30, 3 => 10];

    /**
     * @param list<Item|null> $tiles
     */
    private function __construct(
        private int $serial,
        private int $level,
        private ?\DateTimeImmutable $stockedAt,
        private array $tiles,
    ) {
    }

    public static function none(): self
    {
        return new self(0, 0, null, []);
    }

    public function restocked(int $level, \DateTimeImmutable $now, RandomIntProvider $random): self
    {
        $serial = $this->serial + 1;
        $tiles = [];
        for ($tile = 1; $tile <= self::TILES; ++$tile) {
            $slot = Slot::cases()[$random->between(0, \count(Slot::cases()) - 1)];
            $tiles[] = Item::forLevel(\sprintf('%d-%d', $serial, $tile), $slot, self::rollTier($random), $level);
        }

        return new self($serial, $level, $now, $tiles);
    }

    public function isStaleFor(int $level, \DateTimeImmutable $now): bool
    {
        return $level !== $this->level || null === $this->stockedAt || $this->secondsToRestock($now) <= 0;
    }

    public function secondsToRestock(\DateTimeImmutable $now): int
    {
        $elapsed = null === $this->stockedAt ? self::RESTOCK_SECONDS : $now->getTimestamp() - $this->stockedAt->getTimestamp();

        return max(0, self::RESTOCK_SECONDS - $elapsed);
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

        return new self($this->serial, $this->level, $this->stockedAt, $tiles);
    }

    /**
     * @return list<Item|null>
     */
    public function tiles(): array
    {
        return $this->tiles;
    }

    /**
     * @param array{serial: int, level: int, stockedAt: string|null, tiles: list<array{id: string, slot: string, tier: int, level: int}|null>} $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['serial'],
            $data['level'],
            null === $data['stockedAt'] ? null : new \DateTimeImmutable($data['stockedAt']),
            array_map(static fn (?array $item): ?Item => null === $item ? null : Item::fromArray($item), $data['tiles']),
        );
    }

    /**
     * @return array{serial: int, level: int, stockedAt: string|null, tiles: list<array{id: string, slot: string, tier: int, level: int}|null>}
     */
    public function toArray(): array
    {
        return [
            'serial' => $this->serial,
            'level' => $this->level,
            'stockedAt' => $this->stockedAt?->format(\DateTimeInterface::ATOM),
            'tiles' => array_map(static fn (?Item $item): ?array => $item?->toArray(), $this->tiles),
        ];
    }

    private static function rollTier(RandomIntProvider $random): int
    {
        $roll = $random->between(1, 100);
        foreach (self::TIER_CHANCE_PERCENT as $tier => $chance) {
            if ($roll <= $chance) {
                return $tier;
            }
            $roll -= $chance;
        }

        return array_key_last(self::TIER_CHANCE_PERCENT);
    }
}
