<?php

declare(strict_types=1);

namespace App\Tests\Unit\Character\Application;

use App\Character\Application\Command\RerollShop\RerollShopCommand;
use App\Character\Application\Command\RerollShop\RerollShopHandler;
use App\Character\Application\Item\ItemView;
use App\Character\Application\Query\GetShopOffer\GetShopOfferHandler;
use App\Character\Application\Query\GetShopOffer\GetShopOfferQuery;
use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Domain\Model\Appearance;
use App\Character\Domain\Model\Character;
use App\Character\Domain\Model\CharacterId;
use App\Character\Domain\Model\Item;
use App\Shared\Domain\Model\UserId;
use App\Tests\Double\Character\InMemoryCharacterRepository;
use App\Tests\Double\Character\ScriptedShop;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

final class GetShopOfferHandlerTest extends TestCase
{
    private const USER_ID = '01a1a31d-3df0-7194-80d3-f04533ffb060';

    private InMemoryCharacterRepository $characters;
    private MockClock $clock;

    protected function setUp(): void
    {
        $this->characters = new InMemoryCharacterRepository();
        $this->clock = new MockClock(new \DateTimeImmutable('2026-12-02 12:00:00'));
        $this->characters->save(Character::create(
            CharacterId::fromString('01a1a3a0-0000-7000-8000-000000000001'),
            UserId::fromString(self::USER_ID),
            new Appearance(0, 0, 0, 0, 0),
            $this->clock->now(),
        ));
    }

    public function testStocksAnEmptyShopAndKeepsItWithoutTimeLimit(): void
    {
        $view = $this->handler()(new GetShopOfferQuery(self::USER_ID));
        $this->clock->sleep(30 * 24 * 3600);
        $later = $this->handler()(new GetShopOfferQuery(self::USER_ID));

        self::assertCount(9, $view->tiles);
        self::assertSame(['id' => '1-1', 'slot' => 'gloves', 'tier' => 1, 'level' => 1, 'name' => Item::NAMES['gloves'][1], 'bonus' => ['stat' => 'strength', 'value' => 1], 'price' => 15, 'sellPrice' => 3], (array) $view->tiles[0]);
        self::assertSame(0, $view->freeRerollInSeconds);
        self::assertSame(1, $view->rerollCost);
        self::assertSame(array_map(static fn (?ItemView $item): ?string => $item?->id, $view->tiles), array_map(static fn (?ItemView $item): ?string => $item?->id, $later->tiles));
    }

    public function testRerollIsFreeOnceADayAndThenCostsAGoldTooth(): void
    {
        $this->handler()(new GetShopOfferQuery(self::USER_ID));
        $reroll = new RerollShopHandler($this->characters, ScriptedShop::random(), $this->clock);

        $reroll(new RerollShopCommand(self::USER_ID));
        $afterFree = $this->handler()(new GetShopOfferQuery(self::USER_ID));
        $reroll(new RerollShopCommand(self::USER_ID));

        self::assertSame('2-1', $afterFree->tiles[0]?->id);
        self::assertSame(24 * 3600, $afterFree->freeRerollInSeconds);
        self::assertSame(9, $this->characters->ofUserId(UserId::fromString(self::USER_ID))?->wallet()->goldTeeth());
    }

    public function testFailsWithoutCharacter(): void
    {
        $this->expectException(CharacterNotFound::class);

        $this->handler()(new GetShopOfferQuery('01a1a31d-3df0-7194-80d3-f04533ffffff'));
    }

    private function handler(): GetShopOfferHandler
    {
        return new GetShopOfferHandler($this->characters, ScriptedShop::random(), $this->clock);
    }
}
