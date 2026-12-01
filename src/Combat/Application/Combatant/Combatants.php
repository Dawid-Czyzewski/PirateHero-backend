<?php

declare(strict_types=1);

namespace App\Combat\Application\Combatant;

use App\Character\Domain\Model\Character;
use App\Combat\Domain\Model\CombatantId;
use App\Combat\Domain\Model\Fighter;

final class Combatants
{
    public static function fighterOf(Character $character, string $nick): Fighter
    {
        $stats = $character->effectiveStats();

        return new Fighter(
            $nick,
            $character->level()->value(),
            $stats->strength(),
            $stats->endurance(),
            $stats->technique(),
            $stats->charisma(),
        );
    }

    public static function idOf(Character $character): CombatantId
    {
        return CombatantId::fromString($character->id()->toString());
    }

    /**
     * @return array{strength: int, endurance: int, technique: int, charisma: int}
     */
    public static function statsOf(Character $character): array
    {
        $stats = $character->effectiveStats();

        return [
            'strength' => $stats->strength(),
            'endurance' => $stats->endurance(),
            'technique' => $stats->technique(),
            'charisma' => $stats->charisma(),
        ];
    }

    /**
     * @return array{face: int, hair: int, beard: int, skin: int, tattoo: int}
     */
    public static function lookOf(Character $character): array
    {
        $appearance = $character->appearance();

        return [
            'face' => $appearance->face(),
            'hair' => $appearance->hair(),
            'beard' => $appearance->beard(),
            'skin' => $appearance->skin(),
            'tattoo' => $appearance->tattoo(),
        ];
    }
}
