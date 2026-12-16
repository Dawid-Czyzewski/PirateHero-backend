<?php

declare(strict_types=1);

namespace App\Tests\Unit\Quest\Application;

use App\Character\Domain\Model\Slot;
use App\Quest\Application\Reward\RolledQuestItems;
use App\Quest\Domain\Model\QuestItem;
use App\Tests\Double\Shared\SequenceRandomIntProvider;
use PHPUnit\Framework\TestCase;

final class RolledQuestItemsTest extends TestCase
{
    public function testRollsWithTheItemGeneratorOfTheShop(): void
    {
        $items = new RolledQuestItems(new SequenceRandomIntProvider(1, 95));

        self::assertEquals(new QuestItem(Slot::cases()[1]->value, 3, 12), $items->roll(12, [1 => 60, 2 => 30, 3 => 10]));
    }
}
