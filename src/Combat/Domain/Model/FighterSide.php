<?php

declare(strict_types=1);

namespace App\Combat\Domain\Model;

enum FighterSide: string
{
    case Attacker = 'attacker';
    case Defender = 'defender';

    public function opponent(): self
    {
        return self::Attacker === $this ? self::Defender : self::Attacker;
    }
}
