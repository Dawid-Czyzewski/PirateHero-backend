<?php

declare(strict_types=1);

namespace App\Tests\Double\Character;

use App\Character\Domain\Model\Character;
use App\Tests\Double\Shared\SequenceRandomIntProvider;

final class ScriptedShop
{
    public const GLOVES = '1-1';
    public const SHORTS = '1-2';
    public const SHOES = '1-3';
    public const ACCESSORY = '1-4';
    public const RARE_GLOVES = '1-5';
    public const MASTER_GLOVES = '1-6';

    private const ROLLS = [0, 1, 1, 1, 2, 1, 3, 1, 0, 61, 0, 91];

    public static function random(): SequenceRandomIntProvider
    {
        return new SequenceRandomIntProvider(...self::ROLLS);
    }

    public static function stock(Character $character, \DateTimeImmutable $now): void
    {
        $character->restockShopIfStale($now, self::random());
    }
}
