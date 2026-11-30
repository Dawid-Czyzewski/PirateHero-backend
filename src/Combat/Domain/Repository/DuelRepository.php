<?php

declare(strict_types=1);

namespace App\Combat\Domain\Repository;

use App\Combat\Domain\Model\CombatantId;
use App\Combat\Domain\Model\Duel;
use App\Combat\Domain\Model\DuelId;

interface DuelRepository
{
    public function nextIdentity(): DuelId;

    public function save(Duel $duel): void;

    public function latestBetween(CombatantId $attackerId, CombatantId $defenderId): ?Duel;
}
