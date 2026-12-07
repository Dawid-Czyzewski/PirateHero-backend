<?php

declare(strict_types=1);

namespace App\Tests\Unit\Character\Domain\Model;

use App\Character\Domain\Model\InventoryBalance;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class InventoryBalanceTest extends TestCase
{
    /**
     * @return iterable<string, array{int, int}>
     */
    public static function prices(): iterable
    {
        yield 'a quarter of an even price' => [100, 25];
        yield 'rounded down' => [15, 3];
        yield 'rounded down near the next onion' => [39, 9];
        yield 'never below one onion' => [3, 1];
        yield 'free item still pays one onion' => [0, 1];
    }

    #[DataProvider('prices')]
    public function testSellsForAQuarterOfThePriceRoundedDownWithAtLeastOneOnion(int $price, int $sellPrice): void
    {
        self::assertSame($sellPrice, InventoryBalance::sellPrice($price));
    }
}
