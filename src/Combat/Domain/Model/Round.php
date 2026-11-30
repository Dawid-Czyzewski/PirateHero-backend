<?php

declare(strict_types=1);

namespace App\Combat\Domain\Model;

final readonly class Round
{
    public function __construct(
        public int $number,
        public FighterSide $striker,
        public int $damage,
        public int $attackerHp,
        public int $defenderHp,
    ) {
    }

    /**
     * @return array{number: int, striker: string, damage: int, attackerHp: int, defenderHp: int}
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'striker' => $this->striker->value,
            'damage' => $this->damage,
            'attackerHp' => $this->attackerHp,
            'defenderHp' => $this->defenderHp,
        ];
    }
}
