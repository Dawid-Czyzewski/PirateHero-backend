<?php

declare(strict_types=1);

namespace App\Character\Domain\Model;

final class InventoryBalance
{
    public const SHOP_TILES = 9;
    public const BACKPACK_CAPACITY = 6;
    public const FREE_REROLL_SECONDS = 24 * 3600;
    public const REROLL_GOLD_TEETH = 1;

    public const TIERS = [1, 2, 3];
    public const TIER_CHANCE_PERCENT = [1 => 60, 2 => 30, 3 => 10];
    public const BONUS_PERCENT_PER_LEVEL = [1 => 50, 2 => 100, 3 => 150];
    public const PRICE_PER_LEVEL = [1 => 15, 2 => 40, 3 => 100];
    public const SELL_PERCENT = 25;
    public const MIN_SELL_PRICE = 1;

    private function __construct()
    {
    }

    public static function sellPrice(int $price): int
    {
        return max(self::MIN_SELL_PRICE, intdiv($price * self::SELL_PERCENT, 100));
    }
}
