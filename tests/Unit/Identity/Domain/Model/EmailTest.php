<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity\Domain\Model;

use App\Identity\Domain\Exception\InvalidUserData;
use App\Identity\Domain\Model\Email;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EmailTest extends TestCase
{
    public function testIsTrimmedAndLowercased(): void
    {
        self::assertSame('player@example.com', (new Email('  Player@Example.COM '))->toString());
    }

    public function testEqualityIgnoresCase(): void
    {
        self::assertTrue((new Email('player@example.com'))->equals(new Email('PLAYER@example.com')));
        self::assertFalse((new Email('player@example.com'))->equals(new Email('other@example.com')));
    }

    public function testAcceptsMaxLength(): void
    {
        $value = 'player@'.str_repeat('a', 63).'.'.str_repeat('b', 63).'.'.str_repeat('c', 42).'.pl';
        self::assertSame(Email::MAX_LENGTH, \strlen($value));

        self::assertSame($value, (new Email($value))->toString());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidEmails(): iterable
    {
        yield 'empty' => [''];
        yield 'only spaces' => ['   '];
        yield 'no at' => ['player.example.com'];
        yield 'no domain' => ['player@'];
        yield 'no local part' => ['@example.com'];
        yield 'too long' => [str_repeat('a', Email::MAX_LENGTH).'@example.com'];
    }

    #[DataProvider('invalidEmails')]
    public function testRejectsInvalidValue(string $value): void
    {
        try {
            new Email($value);
            self::fail('Expected InvalidUserData');
        } catch (InvalidUserData $e) {
            self::assertSame('email', $e->field);
        }
    }
}
