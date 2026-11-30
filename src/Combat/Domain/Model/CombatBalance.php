<?php

declare(strict_types=1);

namespace App\Combat\Domain\Model;

final class CombatBalance
{
    public const HP_PER_ENDURANCE = 10;
    public const HP_PER_LEVEL = 5;

    public const DAMAGE_PER_STRENGTH = 2;
    public const DAMAGE_PER_TECHNIQUE = 1;
    public const DAMAGE_VARIANCE_PERCENT = 20;
    public const MIN_DAMAGE = 1;

    public const MAX_ROUNDS = 20;
    public const FIGHT_POINT_COST = 1;

    public const WIN_BASE_EXPERIENCE = 20;
    public const WIN_EXPERIENCE_PER_OPPONENT_LEVEL = 5;
    public const WIN_BASE_ONIONS = 10;
    public const WIN_ONIONS_PER_OPPONENT_LEVEL = 5;
    public const LOSS_EXPERIENCE_PERCENT = 25;
    public const LOSS_ONIONS = 0;

    public const WIN_BASE_MEDALS = 10;
    public const WIN_MEDALS_PER_LEVEL_ABOVE = 2;
    public const LOSS_MEDALS = 5;
    public const DEFENDER_LOSS_MEDALS = 5;

    public const OPPONENT_POOL_SIZE = 15;
    public const OPPONENTS_SHOWN = 5;
    public const REMATCH_COOLDOWN_MINUTES = 60;

    private function __construct()
    {
    }
}
