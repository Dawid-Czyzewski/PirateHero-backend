<?php

declare(strict_types=1);

namespace App\Combat\Domain\Service;

use App\Combat\Domain\Model\CombatBalance;
use App\Combat\Domain\Model\Fighter;
use App\Combat\Domain\Model\FightResult;
use App\Combat\Domain\Model\Reward;

final readonly class RewardPolicy
{
    public function forDuel(FightResult $result, Fighter $attacker, Fighter $defender): Reward
    {
        $victoryExperience = CombatBalance::WIN_BASE_EXPERIENCE + CombatBalance::WIN_EXPERIENCE_PER_OPPONENT_LEVEL * $defender->level();

        if ($result->attackerWon()) {
            return new Reward(
                $victoryExperience,
                CombatBalance::WIN_BASE_ONIONS + CombatBalance::WIN_ONIONS_PER_OPPONENT_LEVEL * $defender->level(),
                CombatBalance::WIN_BASE_MEDALS + CombatBalance::WIN_MEDALS_PER_LEVEL_ABOVE * max(0, $defender->level() - $attacker->level()),
                -CombatBalance::DEFENDER_LOSS_MEDALS,
            );
        }

        return new Reward(
            intdiv($victoryExperience * CombatBalance::LOSS_EXPERIENCE_PERCENT, 100),
            CombatBalance::LOSS_ONIONS,
            -CombatBalance::LOSS_MEDALS,
            0,
        );
    }
}
