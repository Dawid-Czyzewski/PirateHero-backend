<?php

declare(strict_types=1);

namespace App\Character\Domain\Model;

use App\Character\Domain\Exception\ItemNotFound;

final class ItemCatalog
{
    public const BONUS_PER_TIER = 1;
    public const REQUIRED_LEVEL = [1 => 1, 2 => 3, 3 => 6];
    public const PRICE = [1 => 40, 2 => 200, 3 => 600];

    private const NAMES = [
        'gloves' => [1 => 'Bandaże bokserskie', 2 => 'Czerwone rękawice treningowe', 3 => 'Złote rękawice czempiona'],
        'shorts' => [1 => 'Dresowe spodenki', 2 => 'Spodenki z lampasem', 3 => 'Szorty czempiona'],
        'shoes' => [1 => 'Stare tenisówki', 2 => 'Buty bokserskie', 3 => 'Złote buty mistrza'],
        'accessory' => [1 => 'Opaska na czoło', 2 => 'Czarne okulary', 3 => 'Gruby łańcuch'],
    ];

    private function __construct()
    {
    }

    /**
     * @return list<Item>
     */
    public static function all(): array
    {
        $items = [];
        foreach (Slot::cases() as $slot) {
            foreach (self::NAMES[$slot->value] as $tier => $name) {
                $items[] = self::item($slot, $tier, $name);
            }
        }

        return $items;
    }

    public static function find(string $id): Item
    {
        foreach (self::all() as $item) {
            if ($item->id === $id) {
                return $item;
            }
        }

        throw ItemNotFound::withId($id);
    }

    /**
     * @param 1|2|3 $tier
     */
    private static function item(Slot $slot, int $tier, string $name): Item
    {
        return new Item(
            \sprintf('%s-%d', $slot->value, $tier),
            $slot,
            $tier,
            $name,
            $slot->boostedStat(),
            $tier * self::BONUS_PER_TIER,
            self::REQUIRED_LEVEL[$tier],
            self::PRICE[$tier],
        );
    }
}
