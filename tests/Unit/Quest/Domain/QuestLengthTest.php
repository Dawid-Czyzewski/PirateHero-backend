<?php

declare(strict_types=1);

namespace App\Tests\Unit\Quest\Domain;

use App\Quest\Domain\Model\QuestLength;
use PHPUnit\Framework\TestCase;

final class QuestLengthTest extends TestCase
{
    public function testBaseDurationsAreFiveFifteenAndThirtyMinutes(): void
    {
        self::assertSame(300, QuestLength::Short->baseSeconds());
        self::assertSame(900, QuestLength::Medium->baseSeconds());
        self::assertSame(1800, QuestLength::Long->baseSeconds());
    }

    public function testDurationScaleShortensQuests(): void
    {
        self::assertSame(1800, QuestLength::Long->scaledSeconds(1.0));
        self::assertSame(18, QuestLength::Long->scaledSeconds(0.01));
        self::assertSame(9, QuestLength::Medium->scaledSeconds(0.01));
    }

    public function testLongerQuestsCostMoreEnergy(): void
    {
        self::assertSame([5, 10, 20], array_map(static fn (QuestLength $length): int => $length->energyCost(), QuestLength::cases()));
    }

    public function testScaledQuestLastsAtLeastOneSecond(): void
    {
        self::assertSame(1, QuestLength::Short->scaledSeconds(0.0001));
    }
}
