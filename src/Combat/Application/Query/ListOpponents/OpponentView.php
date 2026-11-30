<?php

declare(strict_types=1);

namespace App\Combat\Application\Query\ListOpponents;

use App\Character\Domain\Model\Character;
use App\Combat\Application\Combatant\Combatants;

final readonly class OpponentView
{
    /**
     * @param array{strength: int, endurance: int, technique: int, charisma: int} $stats
     * @param array{face: int, hair: int, beard: int, skin: int, tattoo: int}     $look
     */
    public function __construct(
        public string $id,
        public string $nick,
        public int $level,
        public int $medals,
        public int $maxHp,
        public array $stats,
        public array $look,
    ) {
    }

    public static function of(Character $character, string $nick): self
    {
        return new self(
            $character->id()->toString(),
            $nick,
            $character->level()->value(),
            $character->wallet()->medals(),
            $character->maxHp(),
            Combatants::statsOf($character),
            Combatants::lookOf($character),
        );
    }
}
