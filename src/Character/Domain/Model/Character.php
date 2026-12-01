<?php

declare(strict_types=1);

namespace App\Character\Domain\Model;

use App\Character\Domain\Exception\LevelTooLow;
use App\Character\Domain\Exception\SlotEmpty;
use App\Shared\Domain\Model\UserId;

class Character
{
    public const TRAINING_COST = 10;

    private function __construct(
        private readonly CharacterId $id,
        private readonly UserId $userId,
        private Level $level,
        private Experience $experience,
        private Stats $stats,
        private Stamina $stamina,
        private FightPoints $fightPoints,
        private Wallet $wallet,
        private Appearance $appearance,
        private Equipment $equipment,
        private Backpack $backpack,
    ) {
    }

    public static function create(CharacterId $id, UserId $userId, Appearance $appearance, \DateTimeImmutable $now): self
    {
        return new self(
            $id,
            $userId,
            Level::start(),
            Experience::none(),
            Stats::initial(),
            Stamina::full($now),
            FightPoints::full($now),
            Wallet::initial(),
            $appearance,
            Equipment::empty(),
            Backpack::empty(),
        );
    }

    public function id(): CharacterId
    {
        return $this->id;
    }

    public function userId(): UserId
    {
        return $this->userId;
    }

    public function level(): Level
    {
        return $this->level;
    }

    public function experience(): Experience
    {
        return $this->experience;
    }

    public function gainExperience(int $points): void
    {
        $experience = $this->experience->gain($points);
        $level = $this->level;

        while ($experience->reaches($level->requiredExperience())) {
            $experience = $experience->spend($level->requiredExperience());
            $level = $level->next();
        }

        $this->level = $level;
        $this->experience = $experience;
    }

    public function stats(): Stats
    {
        return $this->stats;
    }

    public function stamina(): Stamina
    {
        return $this->stamina;
    }

    public function spendStamina(int $cost, \DateTimeImmutable $now): void
    {
        $this->stamina = $this->stamina->spend($cost, $now);
    }

    public function fightPoints(): FightPoints
    {
        return $this->fightPoints;
    }

    public function spendFightPoints(int $cost, \DateTimeImmutable $now): void
    {
        $this->fightPoints = $this->fightPoints->spend($cost, $now);
    }

    public function earnOnions(int $amount): void
    {
        $this->wallet = $this->wallet->earnOnions($amount);
    }

    public function changeMedals(int $amount): void
    {
        $this->wallet = $this->wallet->changeMedals($amount);
    }

    public function train(Stat $stat, \DateTimeImmutable $now): void
    {
        $this->stamina = $this->stamina->spend(self::TRAINING_COST, $now);
        $this->stats = $this->stats->trained($stat);
    }

    public function wallet(): Wallet
    {
        return $this->wallet;
    }

    public function appearance(): Appearance
    {
        return $this->appearance;
    }

    public function equipment(): Equipment
    {
        return $this->equipment;
    }

    public function backpack(): Backpack
    {
        return $this->backpack;
    }

    public function buy(Item $item): void
    {
        $backpack = $this->backpack->add($item->id);
        $this->wallet = $this->wallet->spendOnions($item->price);
        $this->backpack = $backpack;
    }

    public function equip(Item $item): void
    {
        if ($this->level->value() < $item->requiredLevel) {
            throw LevelTooLow::forItem($item->requiredLevel, $this->level->value());
        }
        $backpack = $this->backpack->remove($item->id);
        $worn = $this->equipment->itemIn($item->slot);

        $this->backpack = null === $worn ? $backpack : $backpack->add($worn);
        $this->equipment = $this->equipment->with($item->slot, $item->id);
    }

    public function unequip(Slot $slot): void
    {
        $worn = $this->equipment->itemIn($slot) ?? throw SlotEmpty::of($slot);

        $this->backpack = $this->backpack->add($worn);
        $this->equipment = $this->equipment->with($slot, null);
    }

    /**
     * @return list<Item>
     */
    public function equippedItems(): array
    {
        return array_map(ItemCatalog::find(...), $this->equipment->wornItemIds());
    }

    public function effectiveStats(): Stats
    {
        return array_reduce(
            $this->equippedItems(),
            static fn (Stats $stats, Item $item): Stats => $stats->boosted($item->bonusStat, $item->bonusValue),
            $this->stats,
        );
    }

    public function maxHp(): int
    {
        return HitPoints::maximum($this->effectiveStats(), $this->level)->value();
    }
}
