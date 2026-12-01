<?php

declare(strict_types=1);

namespace App\Character\Domain\Model;

enum Slot: string
{
    case Gloves = 'gloves';
    case Shorts = 'shorts';
    case Shoes = 'shoes';
    case Accessory = 'accessory';

    public function boostedStat(): Stat
    {
        return match ($this) {
            self::Gloves => Stat::Strength,
            self::Shorts => Stat::Endurance,
            self::Shoes => Stat::Technique,
            self::Accessory => Stat::Charisma,
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $slot): string => $slot->value, self::cases());
    }
}
