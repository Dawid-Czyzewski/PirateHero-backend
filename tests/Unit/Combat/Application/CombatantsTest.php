<?php

declare(strict_types=1);

namespace App\Tests\Unit\Combat\Application;

use App\Character\Domain\Model\Appearance;
use App\Character\Domain\Model\Character;
use App\Character\Domain\Model\CharacterId;
use App\Combat\Application\Combatant\Combatants;
use App\Shared\Domain\Model\UserId;
use App\Tests\Double\Character\ScriptedShop;
use PHPUnit\Framework\TestCase;

final class CombatantsTest extends TestCase
{
    public function testBuildsTheFighterFromStatsWithWornItems(): void
    {
        $character = Character::create(
            CharacterId::fromString('01a1a3a0-0000-7000-8000-000000000001'),
            UserId::fromString('01a1a31d-3df0-7194-80d3-f04533ffb060'),
            new Appearance(0, 0, 0, 0, 0),
            new \DateTimeImmutable('2026-12-01 12:00:00'),
        );
        ScriptedShop::stock($character, new \DateTimeImmutable('2026-12-01 12:00:00'));
        foreach ([ScriptedShop::GLOVES, ScriptedShop::SHORTS] as $itemId) {
            $character->buy($itemId);
            $character->equip($itemId);
        }

        $fighter = Combatants::fighterOf($character, 'Cebulak');

        self::assertSame(2, $fighter->strength());
        self::assertSame(2, $fighter->endurance());
        self::assertSame(25, $fighter->maxHp());
        self::assertSame($character->maxHp(), $fighter->maxHp());
        self::assertSame(2 * 2 + 1, $fighter->baseDamage());
        self::assertSame(['strength' => 2, 'endurance' => 2, 'technique' => 1, 'charisma' => 1], Combatants::statsOf($character));
    }
}
