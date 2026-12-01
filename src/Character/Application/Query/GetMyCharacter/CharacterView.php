<?php

declare(strict_types=1);

namespace App\Character\Application\Query\GetMyCharacter;

use App\Character\Application\Item\ItemView;
use App\Character\Domain\Model\Character;
use App\Character\Domain\Model\ItemCatalog;
use App\Character\Domain\Model\RegeneratingResource;
use App\Character\Domain\Model\Slot;
use App\Character\Domain\Model\Stat;
use App\Character\Domain\Model\Stats;

final readonly class CharacterView
{
    /**
     * @param array{current: int, required: int}                                  $experience
     * @param array{current: int, max: int, nextPointInSeconds: int|null}         $stamina
     * @param array{current: int, max: int, nextPointInSeconds: int|null}         $fightPoints
     * @param array{strength: int, endurance: int, technique: int, charisma: int} $stats
     * @param array{strength: int, endurance: int, technique: int, charisma: int} $bonuses
     * @param array{strength: int, endurance: int, technique: int, charisma: int} $effectiveStats
     * @param array{onions: int, goldTeeth: int, reach: int, medals: int}         $wallet
     * @param array{face: int, hair: int, beard: int, skin: int, tattoo: int}     $appearance
     * @param array<string, ItemView|null>                                        $equipment
     * @param list<ItemView>                                                      $backpack
     */
    public function __construct(
        public string $id,
        public string $nick,
        public int $level,
        public int $maxHp,
        public array $experience,
        public array $stamina,
        public array $fightPoints,
        public array $stats,
        public array $bonuses,
        public array $effectiveStats,
        public array $wallet,
        public array $appearance,
        public array $equipment,
        public array $backpack,
    ) {
    }

    public static function fromCharacter(Character $character, string $nick, \DateTimeImmutable $now): self
    {
        $level = $character->level();
        $stats = self::statsOf($character->stats());
        $effectiveStats = self::statsOf($character->effectiveStats());
        $wallet = $character->wallet();
        $appearance = $character->appearance();

        return new self(
            $character->id()->toString(),
            $nick,
            $level->value(),
            $character->maxHp(),
            [
                'current' => $character->experience()->points(),
                'required' => $level->requiredExperience(),
            ],
            self::poolOf($character->stamina(), $now),
            self::poolOf($character->fightPoints(), $now),
            $stats,
            [
                'strength' => $effectiveStats['strength'] - $stats['strength'],
                'endurance' => $effectiveStats['endurance'] - $stats['endurance'],
                'technique' => $effectiveStats['technique'] - $stats['technique'],
                'charisma' => $effectiveStats['charisma'] - $stats['charisma'],
            ],
            $effectiveStats,
            [
                'onions' => $wallet->onions(),
                'goldTeeth' => $wallet->goldTeeth(),
                'reach' => $wallet->reach(),
                'medals' => $wallet->medals(),
            ],
            [
                'face' => $appearance->face(),
                'hair' => $appearance->hair(),
                'beard' => $appearance->beard(),
                'skin' => $appearance->skin(),
                'tattoo' => $appearance->tattoo(),
            ],
            self::equipmentOf($character),
            array_map(static fn (string $itemId): ItemView => ItemView::fromItem(ItemCatalog::find($itemId)), $character->backpack()->itemIds()),
        );
    }

    /**
     * @return array{strength: int, endurance: int, technique: int, charisma: int}
     */
    private static function statsOf(Stats $stats): array
    {
        return [
            'strength' => $stats->of(Stat::Strength),
            'endurance' => $stats->of(Stat::Endurance),
            'technique' => $stats->of(Stat::Technique),
            'charisma' => $stats->of(Stat::Charisma),
        ];
    }

    /**
     * @return array<string, ItemView|null>
     */
    private static function equipmentOf(Character $character): array
    {
        $equipment = [];
        foreach (Slot::cases() as $slot) {
            $itemId = $character->equipment()->itemIn($slot);
            $equipment[$slot->value] = null === $itemId ? null : ItemView::fromItem(ItemCatalog::find($itemId));
        }

        return $equipment;
    }

    /**
     * @return array{current: int, max: int, nextPointInSeconds: int|null}
     */
    private static function poolOf(RegeneratingResource $resource, \DateTimeImmutable $now): array
    {
        return [
            'current' => $resource->current($now),
            'max' => $resource::max(),
            'nextPointInSeconds' => $resource->secondsToNextPoint($now),
        ];
    }
}
