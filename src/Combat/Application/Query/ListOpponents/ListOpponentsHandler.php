<?php

declare(strict_types=1);

namespace App\Combat\Application\Query\ListOpponents;

use App\Character\Application\Player\PlayerNicks;
use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Domain\Model\Character;
use App\Character\Domain\Repository\CharacterRepository;
use App\Combat\Domain\Model\CombatBalance;
use App\Combat\Domain\Random\RandomIntProvider;
use App\Shared\Domain\Model\UserId;

final readonly class ListOpponentsHandler
{
    public function __construct(
        private CharacterRepository $characters,
        private PlayerNicks $nicks,
        private RandomIntProvider $random,
    ) {
    }

    /**
     * @return list<OpponentView>
     *
     * @throws CharacterNotFound
     */
    public function __invoke(ListOpponentsQuery $query): array
    {
        $userId = UserId::fromString($query->userId);
        $player = $this->characters->ofUserId($userId) ?? throw CharacterNotFound::forUser($userId);

        $pool = $this->characters->rivalsOf($userId, $player->level()->value(), $player->wallet()->medals(), CombatBalance::OPPONENT_POOL_SIZE);
        $chosen = $this->pick($pool, CombatBalance::OPPONENTS_SHOWN);
        usort($chosen, static fn (Character $a, Character $b): int => $a->level()->value() <=> $b->level()->value());

        return array_map(fn (Character $rival): OpponentView => OpponentView::of($rival, $this->nicks->nickOf($rival->userId())), $chosen);
    }

    /**
     * @param list<Character> $pool
     *
     * @return list<Character>
     */
    private function pick(array $pool, int $count): array
    {
        $chosen = [];
        while ([] !== $pool && \count($chosen) < $count) {
            $index = $this->random->between(0, \count($pool) - 1);
            $chosen[] = $pool[$index];
            array_splice($pool, $index, 1);
        }

        return $chosen;
    }
}
