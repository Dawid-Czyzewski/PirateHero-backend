<?php

declare(strict_types=1);

namespace App\Character\Domain\Model;

use App\Shared\Domain\Random\RandomIntProvider;

final class ItemGenerator
{
    private function __construct()
    {
    }

    /**
     * @param non-empty-array<int, int> $tierChancePercent
     */
    public static function roll(string $id, int $level, array $tierChancePercent, RandomIntProvider $random): Item
    {
        $slot = Slot::cases()[$random->between(0, \count(Slot::cases()) - 1)];

        return Item::forLevel($id, $slot, self::rollTier($tierChancePercent, $random), $level);
    }

    /**
     * @param non-empty-array<int, int> $tierChancePercent
     */
    private static function rollTier(array $tierChancePercent, RandomIntProvider $random): int
    {
        $roll = $random->between(1, 100);
        foreach ($tierChancePercent as $tier => $chance) {
            if ($roll <= $chance) {
                return $tier;
            }
            $roll -= $chance;
        }

        return array_key_last($tierChancePercent);
    }
}
