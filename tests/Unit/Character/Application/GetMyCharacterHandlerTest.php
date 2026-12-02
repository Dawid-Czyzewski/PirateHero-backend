<?php

declare(strict_types=1);

namespace App\Tests\Unit\Character\Application;

use App\Character\Application\Item\ItemView;
use App\Character\Application\Query\GetMyCharacter\GetMyCharacterHandler;
use App\Character\Application\Query\GetMyCharacter\GetMyCharacterQuery;
use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Domain\Model\Appearance;
use App\Character\Domain\Model\Character;
use App\Character\Domain\Model\CharacterId;
use App\Shared\Domain\Model\UserId;
use App\Tests\Double\Character\InMemoryCharacterRepository;
use App\Tests\Double\Character\InMemoryPlayerNicks;
use App\Tests\Double\Character\ScriptedShop;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

final class GetMyCharacterHandlerTest extends TestCase
{
    private const USER_ID = '01a1a31d-3df0-7194-80d3-f04533ffb060';
    private const CHARACTER_ID = '01a1a3a0-0000-7000-8000-000000000001';

    public function testReturnsViewOfUsersCharacter(): void
    {
        $characters = new InMemoryCharacterRepository();
        $characters->save(Character::create(
            CharacterId::fromString(self::CHARACTER_ID),
            UserId::fromString(self::USER_ID),
            new Appearance(face: 3, hair: 1, beard: 7, skin: 4, tattoo: 0),
            new \DateTimeImmutable('2026-11-19 12:00:00'),
        ));

        $view = (new GetMyCharacterHandler($characters, self::nicks(), new MockClock(new \DateTimeImmutable('2026-11-19 12:00:00'))))(new GetMyCharacterQuery(self::USER_ID));

        self::assertSame(self::CHARACTER_ID, $view->id);
        self::assertSame('Cebulak', $view->nick);
        self::assertSame(1, $view->level);
        self::assertSame(15, $view->maxHp);
        self::assertSame(['current' => 0, 'required' => 100], $view->experience);
        self::assertSame(['strength' => 1, 'endurance' => 1, 'technique' => 1, 'charisma' => 1], $view->stats);
        self::assertSame(['current' => 100, 'max' => 100, 'nextPointInSeconds' => null], $view->stamina);
        self::assertSame(['onions' => 100, 'goldTeeth' => 10, 'reach' => 0, 'medals' => 0], $view->wallet);
        self::assertSame(['face' => 3, 'hair' => 1, 'beard' => 7, 'skin' => 4, 'tattoo' => 0], $view->appearance);
        self::assertSame(['gloves' => null, 'shorts' => null, 'shoes' => null, 'accessory' => null], $view->equipment);
        self::assertSame([], $view->backpack);
        self::assertSame(['strength' => 0, 'endurance' => 0, 'technique' => 0, 'charisma' => 0], $view->bonuses);
        self::assertSame($view->stats, $view->effectiveStats);
    }

    public function testShowsWornItemsBonusesAndTheBackpack(): void
    {
        $character = Character::create(
            CharacterId::fromString(self::CHARACTER_ID),
            UserId::fromString(self::USER_ID),
            new Appearance(face: 3, hair: 1, beard: 7, skin: 4, tattoo: 0),
            new \DateTimeImmutable('2026-11-19 12:00:00'),
        );
        ScriptedShop::stock($character, new \DateTimeImmutable('2026-11-19 12:00:00'));
        $character->buy(ScriptedShop::SHOES);
        $character->equip(ScriptedShop::SHOES);
        $character->buy(ScriptedShop::ACCESSORY);
        $characters = new InMemoryCharacterRepository();
        $characters->save($character);

        $view = (new GetMyCharacterHandler($characters, self::nicks(), new MockClock(new \DateTimeImmutable('2026-11-19 12:00:00'))))(new GetMyCharacterQuery(self::USER_ID));

        self::assertSame(['strength' => 1, 'endurance' => 1, 'technique' => 1, 'charisma' => 1], $view->stats);
        self::assertSame(['strength' => 0, 'endurance' => 0, 'technique' => 1, 'charisma' => 0], $view->bonuses);
        self::assertSame(['strength' => 1, 'endurance' => 1, 'technique' => 2, 'charisma' => 1], $view->effectiveStats);
        self::assertSame('Stare tenisówki', $view->equipment['shoes']?->name);
        self::assertNull($view->equipment['gloves']);
        self::assertSame([ScriptedShop::ACCESSORY], array_map(static fn (ItemView $item): string => $item->id, $view->backpack));
        self::assertSame(['stat' => 'charisma', 'value' => 1], $view->backpack[0]->bonus);
        self::assertSame(70, $view->wallet['onions']);
        self::assertSame(1, $view->backpack[0]->level);
    }

    public function testThrowsWhenUserHasNoCharacter(): void
    {
        $this->expectException(CharacterNotFound::class);

        (new GetMyCharacterHandler(new InMemoryCharacterRepository(), self::nicks(), new MockClock(new \DateTimeImmutable('2026-11-19 12:00:00'))))(new GetMyCharacterQuery(self::USER_ID));
    }

    private static function nicks(): InMemoryPlayerNicks
    {
        return new InMemoryPlayerNicks([self::USER_ID => 'Cebulak']);
    }
}
