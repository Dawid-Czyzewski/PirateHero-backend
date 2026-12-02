<?php

declare(strict_types=1);

namespace App\Tests\Unit\Character\Domain\Model;

use App\Character\Domain\Exception\InsufficientGoldTeeth;
use App\Character\Domain\Exception\InsufficientOnions;
use App\Character\Domain\Exception\InvalidCharacterData;
use App\Character\Domain\Model\Wallet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class WalletTest extends TestCase
{
    public function testInitialWalletHasStartingBalances(): void
    {
        $wallet = Wallet::initial();

        self::assertSame(100, $wallet->onions());
        self::assertSame(10, $wallet->goldTeeth());
        self::assertSame(0, $wallet->reach());
        self::assertSame(0, $wallet->medals());
    }

    public function testEarningOnionsAddsToTheBalanceOnly(): void
    {
        $wallet = Wallet::initial()->earnOnions(35);

        self::assertSame(135, $wallet->onions());
        self::assertSame(10, $wallet->goldTeeth());
        self::assertSame(135, $wallet->earnOnions(0)->onions());
    }

    public function testMedalsGrowAndShrinkButNeverBelowZero(): void
    {
        $wallet = Wallet::initial()->changeMedals(16)->changeMedals(-5);

        self::assertSame(11, $wallet->medals());
        self::assertSame(100, $wallet->onions());
        self::assertSame(0, $wallet->changeMedals(-20)->medals());
    }

    public function testCannotEarnNegativeOnions(): void
    {
        $this->expectException(InvalidCharacterData::class);

        Wallet::initial()->earnOnions(-1);
    }

    public function testAcceptsZeroBalances(): void
    {
        $wallet = new Wallet(onions: 0, goldTeeth: 0, reach: 0, medals: 0);

        self::assertSame(0, $wallet->onions());
        self::assertSame(0, $wallet->medals());
    }

    /**
     * @return iterable<string, array{array{int, int, int, int}, string}>
     */
    public static function negativeBalances(): iterable
    {
        yield 'onions' => [[-1, 0, 0, 0], 'onions'];
        yield 'gold teeth' => [[0, -1, 0, 0], 'goldTeeth'];
        yield 'reach' => [[0, 0, -1, 0], 'reach'];
        yield 'medals' => [[0, 0, 0, -1], 'medals'];
    }

    /**
     * @param array{int, int, int, int} $values
     */
    #[DataProvider('negativeBalances')]
    public function testRejectsNegativeBalance(array $values, string $field): void
    {
        try {
            new Wallet(...$values);
            self::fail('Expected InvalidCharacterData');
        } catch (InvalidCharacterData $e) {
            self::assertSame($field, $e->field);
        }
    }

    public function testSpendingOnionsLowersOnlyTheOnions(): void
    {
        $wallet = Wallet::initial()->spendOnions(100);

        self::assertSame(0, $wallet->onions());
        self::assertSame(10, $wallet->goldTeeth());
    }

    public function testSpendingGoldTeethLowersOnlyTheGoldTeeth(): void
    {
        $wallet = Wallet::initial()->spendGoldTeeth(1);

        self::assertSame(9, $wallet->goldTeeth());
        self::assertSame(100, $wallet->onions());
    }

    public function testRefusesToSpendMoreGoldTeethThanItHas(): void
    {
        try {
            Wallet::initial()->spendGoldTeeth(11);
            self::fail('Expected InsufficientGoldTeeth');
        } catch (InsufficientGoldTeeth $e) {
            self::assertSame([11, 10], [$e->price, $e->available]);
        }
    }

    public function testRefusesToSpendMoreOnionsThanItHas(): void
    {
        try {
            Wallet::initial()->spendOnions(101);
            self::fail('Expected InsufficientOnions');
        } catch (InsufficientOnions $e) {
            self::assertSame([101, 100], [$e->price, $e->available]);
        }
    }
}
