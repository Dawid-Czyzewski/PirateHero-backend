<?php

declare(strict_types=1);

namespace App\Combat\Application\Command\Duel;

final readonly class DuelView
{
    /**
     * @param array{name: string, level: int, strength: int, endurance: int, technique: int, charisma: int, maxHp: int}                                                                                                    $attacker
     * @param array{id: string, look: array{face: int, hair: int, beard: int, skin: int, tattoo: int}, fighter: array{name: string, level: int, strength: int, endurance: int, technique: int, charisma: int, maxHp: int}} $defender
     * @param array{winner: string, knockout: bool, rounds: list<array{number: int, striker: string, damage: int, attackerHp: int, defenderHp: int}>}                                                                      $result
     * @param array{experience: int, onions: int, medals: int}                                                                                                                                                             $reward
     * @param array{before: int, after: int}                                                                                                                                                                               $level
     * @param array{before: int, after: int}                                                                                                                                                                               $medals
     */
    public function __construct(
        public array $attacker,
        public array $defender,
        public array $result,
        public array $reward,
        public array $level,
        public array $medals,
        public int $fightPointCost,
    ) {
    }
}
