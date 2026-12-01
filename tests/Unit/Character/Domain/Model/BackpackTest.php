<?php

declare(strict_types=1);

namespace App\Tests\Unit\Character\Domain\Model;

use App\Character\Domain\Exception\BackpackFull;
use App\Character\Domain\Exception\ItemNotInBackpack;
use App\Character\Domain\Model\Backpack;
use PHPUnit\Framework\TestCase;

final class BackpackTest extends TestCase
{
    public function testStartsEmptyAndKeepsDuplicates(): void
    {
        $backpack = Backpack::empty()->add('gloves-1')->add('gloves-1');

        self::assertSame([], Backpack::empty()->itemIds());
        self::assertSame(['gloves-1', 'gloves-1'], $backpack->itemIds());
    }

    public function testRefusesTheSeventeenthItem(): void
    {
        $backpack = Backpack::fromArray(array_fill(0, Backpack::CAPACITY, 'shoes-1'));

        $this->expectException(BackpackFull::class);

        $backpack->add('shoes-1');
    }

    public function testRemovesOneCopyOfAnItem(): void
    {
        $backpack = Backpack::fromArray(['gloves-1', 'shoes-1', 'gloves-1'])->remove('gloves-1');

        self::assertSame(['shoes-1', 'gloves-1'], $backpack->itemIds());
    }

    public function testFailsToRemoveAMissingItem(): void
    {
        $this->expectException(ItemNotInBackpack::class);

        Backpack::empty()->remove('gloves-1');
    }
}
