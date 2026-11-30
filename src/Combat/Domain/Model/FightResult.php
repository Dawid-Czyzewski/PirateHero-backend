<?php

declare(strict_types=1);

namespace App\Combat\Domain\Model;

final readonly class FightResult
{
    public function __construct(
        public FighterSide $winner,
        public bool $knockout,
        public FightLog $log,
    ) {
    }

    public function attackerWon(): bool
    {
        return FighterSide::Attacker === $this->winner;
    }

    /**
     * @return array{winner: string, knockout: bool, rounds: list<array{number: int, striker: string, damage: int, attackerHp: int, defenderHp: int}>}
     */
    public function toArray(): array
    {
        return [
            'winner' => $this->winner->value,
            'knockout' => $this->knockout,
            'rounds' => $this->log->toArray(),
        ];
    }
}
