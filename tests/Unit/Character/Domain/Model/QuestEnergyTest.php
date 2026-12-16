<?php

declare(strict_types=1);

namespace App\Tests\Unit\Character\Domain\Model;

use App\Character\Domain\Exception\InsufficientQuestEnergy;
use App\Character\Domain\Exception\InvalidCharacterData;
use App\Character\Domain\Model\QuestEnergy;
use PHPUnit\Framework\TestCase;

final class QuestEnergyTest extends TestCase
{
    private const NOW = '2026-12-16 12:00:00';

    public function testStartsFullWithoutTimer(): void
    {
        $energy = QuestEnergy::full(self::at(self::NOW));

        self::assertSame(100, $energy->current(self::at(self::NOW)));
        self::assertNull($energy->secondsToNextPoint(self::at(self::NOW)));
    }

    public function testRegeneratesOnePointEveryFiveMinutesUpToTheMaximum(): void
    {
        $energy = QuestEnergy::full(self::at(self::NOW))->spend(20, self::at(self::NOW));

        self::assertSame(80, $energy->current(self::at('2026-12-16 12:04:59')));
        self::assertSame(1, $energy->secondsToNextPoint(self::at('2026-12-16 12:04:59')));
        self::assertSame(81, $energy->current(self::at('2026-12-16 12:05:00')));
        self::assertSame(300, $energy->secondsToNextPoint(self::at('2026-12-16 12:05:00')));
        self::assertSame(100, $energy->current(self::at('2026-12-16 13:40:00')));
        self::assertSame(100, $energy->current(self::at('2026-12-17 12:00:00')));
    }

    public function testSpendingKeepsTheRunningTimer(): void
    {
        $energy = QuestEnergy::full(self::at(self::NOW))->spend(20, self::at(self::NOW))->spend(5, self::at('2026-12-16 12:07:00'));

        self::assertSame(76, $energy->current(self::at('2026-12-16 12:07:00')));
        self::assertSame(180, $energy->secondsToNextPoint(self::at('2026-12-16 12:07:00')));
    }

    public function testRefusesToSpendMoreThanAvailable(): void
    {
        try {
            (new QuestEnergy(4, self::at(self::NOW)))->spend(5, self::at(self::NOW));
            self::fail('Expected missing quest energy.');
        } catch (InsufficientQuestEnergy $error) {
            self::assertSame(5, $error->cost);
            self::assertSame(4, $error->available);
        }
    }

    public function testRejectsValuesOutsideTheRange(): void
    {
        $this->expectException(InvalidCharacterData::class);

        new QuestEnergy(101, self::at(self::NOW));
    }

    private static function at(string $time): \DateTimeImmutable
    {
        return new \DateTimeImmutable($time);
    }
}
