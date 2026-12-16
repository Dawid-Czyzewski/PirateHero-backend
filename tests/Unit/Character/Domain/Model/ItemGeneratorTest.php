<?php

declare(strict_types=1);

namespace App\Tests\Unit\Character\Domain\Model;

use App\Character\Domain\Model\ItemGenerator;
use App\Character\Domain\Model\Slot;
use App\Tests\Double\Shared\SequenceRandomIntProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ItemGeneratorTest extends TestCase
{
    /**
     * @return iterable<string, array{int, int}>
     */
    public static function tierRolls(): iterable
    {
        yield 'lowest roll' => [1, 1];
        yield 'last of tier 1' => [80, 1];
        yield 'first of tier 2' => [81, 2];
        yield 'highest roll skips a tier without chance' => [100, 2];
    }

    #[DataProvider('tierRolls')]
    public function testRollsTheSlotAndTierForTheLevel(int $roll, int $tier): void
    {
        $item = ItemGenerator::roll('any-id', 7, [1 => 80, 2 => 20, 3 => 0], new SequenceRandomIntProvider(2, $roll));

        self::assertSame('any-id', $item->id);
        self::assertSame(Slot::cases()[2], $item->slot);
        self::assertSame($tier, $item->tier);
        self::assertSame(7, $item->level);
    }
}
