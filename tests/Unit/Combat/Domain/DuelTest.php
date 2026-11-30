<?php

declare(strict_types=1);

namespace App\Tests\Unit\Combat\Domain;

use App\Combat\Domain\Model\CombatantId;
use App\Combat\Domain\Model\Duel;
use App\Combat\Domain\Model\DuelId;
use App\Combat\Domain\Model\FighterSide;
use App\Combat\Domain\Model\FightLog;
use App\Combat\Domain\Model\FightResult;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DuelTest extends TestCase
{
    public function testRecordsWhoFoughtWhoWonAndTheMedalsChange(): void
    {
        $duel = self::duelAt('2026-11-30 12:00:00');

        self::assertSame('01a1a3a0-0000-7000-8000-000000000001', $duel->attackerId()->toString());
        self::assertSame('01a1a3a0-0000-7000-8000-000000000002', $duel->defenderId()->toString());
        self::assertTrue($duel->attackerWon());
        self::assertSame(10, $duel->attackerMedalsChange());
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function rematchTimes(): iterable
    {
        yield 'right after the duel' => ['2026-11-30 12:00:00', 60];
        yield 'half a minute later' => ['2026-11-30 12:00:30', 60];
        yield 'after 59 minutes' => ['2026-11-30 12:59:00', 1];
        yield 'after an hour' => ['2026-11-30 13:00:00', 0];
        yield 'next day' => ['2026-12-01 12:00:00', 0];
    }

    #[DataProvider('rematchTimes')]
    public function testAllowsARematchAfterAnHour(string $now, int $minutesLeft): void
    {
        self::assertSame($minutesLeft, self::duelAt('2026-11-30 12:00:00')->minutesUntilRematch(new \DateTimeImmutable($now)));
    }

    private static function duelAt(string $time): Duel
    {
        return Duel::record(
            DuelId::fromString('01a1a3b0-0000-7000-8000-000000000001'),
            CombatantId::fromString('01a1a3a0-0000-7000-8000-000000000001'),
            CombatantId::fromString('01a1a3a0-0000-7000-8000-000000000002'),
            new FightResult(FighterSide::Attacker, true, new FightLog([])),
            10,
            new \DateTimeImmutable($time),
        );
    }
}
