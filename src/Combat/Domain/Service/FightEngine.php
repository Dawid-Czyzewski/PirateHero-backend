<?php

declare(strict_types=1);

namespace App\Combat\Domain\Service;

use App\Combat\Domain\Model\CombatBalance;
use App\Combat\Domain\Model\Fighter;
use App\Combat\Domain\Model\FighterSide;
use App\Combat\Domain\Model\FightLog;
use App\Combat\Domain\Model\FightResult;
use App\Combat\Domain\Model\Round;
use App\Shared\Domain\Random\RandomIntProvider;

final readonly class FightEngine
{
    public function __construct(private RandomIntProvider $random)
    {
    }

    public function fight(Fighter $attacker, Fighter $defender): FightResult
    {
        $fighters = [FighterSide::Attacker->value => $attacker, FighterSide::Defender->value => $defender];
        $hp = [FighterSide::Attacker->value => $attacker->maxHp(), FighterSide::Defender->value => $defender->maxHp()];
        $striker = self::initiative($attacker, $defender);
        $rounds = [];

        for ($number = 1; $number <= CombatBalance::MAX_ROUNDS; ++$number) {
            $target = $striker->opponent();
            $damage = $this->damage($fighters[$striker->value]);
            $hp[$target->value] = max(0, $hp[$target->value] - $damage);
            $rounds[] = new Round($number, $striker, $damage, $hp[FighterSide::Attacker->value], $hp[FighterSide::Defender->value]);

            if (0 === $hp[$target->value]) {
                return new FightResult($striker, true, new FightLog($rounds));
            }
            $striker = $target;
        }

        return new FightResult(
            self::onPoints($attacker, $hp[FighterSide::Attacker->value], $defender, $hp[FighterSide::Defender->value]),
            false,
            new FightLog($rounds),
        );
    }

    public function damage(Fighter $striker): int
    {
        $variance = $this->random->between(-CombatBalance::DAMAGE_VARIANCE_PERCENT, CombatBalance::DAMAGE_VARIANCE_PERCENT);

        return max(CombatBalance::MIN_DAMAGE, (int) round($striker->baseDamage() * (100 + $variance) / 100));
    }

    private static function initiative(Fighter $attacker, Fighter $defender): FighterSide
    {
        return $defender->technique() > $attacker->technique() ? FighterSide::Defender : FighterSide::Attacker;
    }

    private static function onPoints(Fighter $attacker, int $attackerHp, Fighter $defender, int $defenderHp): FighterSide
    {
        return $attackerHp * $defender->maxHp() >= $defenderHp * $attacker->maxHp() ? FighterSide::Attacker : FighterSide::Defender;
    }
}
