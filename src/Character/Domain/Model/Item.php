<?php

declare(strict_types=1);

namespace App\Character\Domain\Model;

use App\Character\Domain\Exception\InvalidCharacterData;

final readonly class Item
{
    public const TIERS = [1, 2, 3];
    public const BONUS_PERCENT_PER_LEVEL = [1 => 50, 2 => 100, 3 => 150];
    public const PRICE_PER_LEVEL = [1 => 15, 2 => 40, 3 => 100];

    private const NAMES = [
        'gloves' => [1 => 'Bandaże bokserskie', 2 => 'Czerwone rękawice treningowe', 3 => 'Złote rękawice czempiona'],
        'shorts' => [1 => 'Dresowe spodenki', 2 => 'Spodenki z lampasem', 3 => 'Szorty czempiona'],
        'shoes' => [1 => 'Stare tenisówki', 2 => 'Buty bokserskie', 3 => 'Złote buty mistrza'],
        'accessory' => [1 => 'Opaska na czoło', 2 => 'Czarne okulary', 3 => 'Gruby łańcuch'],
    ];

    public string $name;
    public Stat $bonusStat;
    public int $bonusValue;
    public int $price;

    /**
     * @param 1|2|3 $tier
     */
    private function __construct(
        public string $id,
        public Slot $slot,
        public int $tier,
        public int $level,
    ) {
        $this->name = self::NAMES[$slot->value][$tier];
        $this->bonusStat = $slot->boostedStat();
        $this->bonusValue = max(1, (int) round($level * self::BONUS_PERCENT_PER_LEVEL[$tier] / 100));
        $this->price = self::PRICE_PER_LEVEL[$tier] * $level;
    }

    public static function forLevel(string $id, Slot $slot, int $tier, int $level): self
    {
        if (!\in_array($tier, self::TIERS, true)) {
            throw InvalidCharacterData::outOfRange('tier', $tier, 1, 3);
        }
        if ($level < Level::MIN) {
            throw InvalidCharacterData::belowMinimum('level', $level, Level::MIN);
        }

        return new self($id, $slot, $tier, $level);
    }

    /**
     * @param array{id: string, slot: string, tier: int, level: int} $data
     */
    public static function fromArray(array $data): self
    {
        return self::forLevel($data['id'], Slot::from($data['slot']), $data['tier'], $data['level']);
    }

    /**
     * @return array{id: string, slot: string, tier: int, level: int}
     */
    public function toArray(): array
    {
        return ['id' => $this->id, 'slot' => $this->slot->value, 'tier' => $this->tier, 'level' => $this->level];
    }
}
