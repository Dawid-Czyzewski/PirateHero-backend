<?php

declare(strict_types=1);

namespace App\Combat\Domain\Model;

class Duel
{
    private function __construct(
        private readonly DuelId $id,
        private readonly CombatantId $attackerId,
        private readonly CombatantId $defenderId,
        private readonly \DateTimeImmutable $foughtAt,
        private readonly bool $attackerWon,
        private readonly int $attackerMedalsChange,
    ) {
    }

    public static function record(
        DuelId $id,
        CombatantId $attackerId,
        CombatantId $defenderId,
        FightResult $result,
        int $attackerMedalsChange,
        \DateTimeImmutable $foughtAt,
    ): self {
        return new self($id, $attackerId, $defenderId, $foughtAt, $result->attackerWon(), $attackerMedalsChange);
    }

    public function id(): DuelId
    {
        return $this->id;
    }

    public function attackerId(): CombatantId
    {
        return $this->attackerId;
    }

    public function defenderId(): CombatantId
    {
        return $this->defenderId;
    }

    public function foughtAt(): \DateTimeImmutable
    {
        return $this->foughtAt;
    }

    public function attackerWon(): bool
    {
        return $this->attackerWon;
    }

    public function attackerMedalsChange(): int
    {
        return $this->attackerMedalsChange;
    }
}
