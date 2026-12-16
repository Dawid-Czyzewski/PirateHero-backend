<?php

declare(strict_types=1);

namespace App\Character\Application\Query\GetMyCharacter;

use App\Character\Application\Item\ItemView;
use App\Character\Domain\Model\Character;
use App\Character\Domain\Model\RegeneratingResource;
use App\Character\Domain\Model\Slot;
use App\Character\Domain\Model\Stat;
use App\Character\Domain\Model\Stats;

final readonly class CharacterView
{
    /**
     * @param array{current: int, required: int}                                                                                                                                                                                      $experience
     * @param array{current: int, max: int, nextPointInSeconds: int|null}                                                                                                                                                             $stamina
     * @param array{current: int, max: int, nextPointInSeconds: int|null}                                                                                                                                                             $fightPoints
     * @param array{current: int, max: int, nextPointInSeconds: int|null}                                                                                                                                                             $questEnergy
     * @param array{strength: array{base: int, items: int, total: int}, endurance: array{base: int, items: int, total: int}, technique: array{base: int, items: int, total: int}, charisma: array{base: int, items: int, total: int}} $stats
     * @param array{onions: int, goldTeeth: int, reach: int, medals: int}                                                                                                                                                             $wallet
     * @param array{face: int, hair: int, beard: int, skin: int, tattoo: int}                                                                                                                                                         $appearance
     * @param array<string, ItemView|null>                                                                                                                                                                                            $equipment
     * @param list<ItemView|null>                                                                                                                                                                                                     $backpack
     */
    public function __construct(
        public string $id,
        public string $nick,
        public int $level,
        public int $maxHp,
        public array $experience,
        public array $stamina,
        public array $fightPoints,
        public array $questEnergy,
        public array $stats,
        public array $wallet,
        public array $appearance,
        public array $equipment,
        public array $backpack,
    ) {
    }

    public static function fromCharacter(Character $character, string $nick, \DateTimeImmutable $now): self
    {
        $level = $character->level();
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
            self::poolOf($character->questEnergy(), $now),
            self::statsOf($character->stats(), $character->effectiveStats()),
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
            array_map(ItemView::fromNullableItem(...), $character->backpack()->places()),
        );
    }

    /**
     * @return array{strength: array{base: int, items: int, total: int}, endurance: array{base: int, items: int, total: int}, technique: array{base: int, items: int, total: int}, charisma: array{base: int, items: int, total: int}}
     */
    private static function statsOf(Stats $base, Stats $total): array
    {
        return [
            'strength' => self::statOf(Stat::Strength, $base, $total),
            'endurance' => self::statOf(Stat::Endurance, $base, $total),
            'technique' => self::statOf(Stat::Technique, $base, $total),
            'charisma' => self::statOf(Stat::Charisma, $base, $total),
        ];
    }

    /**
     * @return array{base: int, items: int, total: int}
     */
    private static function statOf(Stat $stat, Stats $base, Stats $total): array
    {
        return ['base' => $base->of($stat), 'items' => $total->of($stat) - $base->of($stat), 'total' => $total->of($stat)];
    }

    /**
     * @return array<string, ItemView|null>
     */
    private static function equipmentOf(Character $character): array
    {
        $equipment = [];
        foreach (Slot::cases() as $slot) {
            $equipment[$slot->value] = ItemView::fromNullableItem($character->equipment()->itemIn($slot));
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
