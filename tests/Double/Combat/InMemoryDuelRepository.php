<?php

declare(strict_types=1);

namespace App\Tests\Double\Combat;

use App\Combat\Domain\Model\CombatantId;
use App\Combat\Domain\Model\Duel;
use App\Combat\Domain\Model\DuelId;
use App\Combat\Domain\Repository\DuelRepository;
use Symfony\Component\Uid\Uuid;

final class InMemoryDuelRepository implements DuelRepository
{
    /** @var list<Duel> */
    private array $duels = [];

    public function nextIdentity(): DuelId
    {
        return DuelId::fromString(Uuid::v7()->toRfc4122());
    }

    public function save(Duel $duel): void
    {
        $this->duels[] = $duel;
    }

    public function latestBetween(CombatantId $attackerId, CombatantId $defenderId): ?Duel
    {
        $latest = null;
        foreach ($this->duels as $duel) {
            if ($duel->attackerId()->equals($attackerId) && $duel->defenderId()->equals($defenderId)
                && (null === $latest || $duel->foughtAt() > $latest->foughtAt())) {
                $latest = $duel;
            }
        }

        return $latest;
    }

    /**
     * @return list<Duel>
     */
    public function all(): array
    {
        return $this->duels;
    }
}
