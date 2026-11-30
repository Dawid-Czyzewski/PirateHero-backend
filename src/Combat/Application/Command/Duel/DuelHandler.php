<?php

declare(strict_types=1);

namespace App\Combat\Application\Command\Duel;

use App\Character\Application\Player\PlayerNicks;
use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Domain\Exception\InsufficientFightPoints;
use App\Character\Domain\Model\Character;
use App\Character\Domain\Model\CharacterId;
use App\Character\Domain\Repository\CharacterRepository;
use App\Combat\Application\Combatant\Combatants;
use App\Combat\Domain\Exception\OpponentNotFound;
use App\Combat\Domain\Exception\RematchTooSoon;
use App\Combat\Domain\Exception\SelfDuel;
use App\Combat\Domain\Model\CombatBalance;
use App\Combat\Domain\Model\Duel;
use App\Combat\Domain\Model\Fighter;
use App\Combat\Domain\Model\FightResult;
use App\Combat\Domain\Model\Reward;
use App\Combat\Domain\Repository\DuelRepository;
use App\Combat\Domain\Service\FightEngine;
use App\Combat\Domain\Service\RewardPolicy;
use App\Shared\Domain\Model\UserId;
use Psr\Clock\ClockInterface;

final readonly class DuelHandler
{
    public function __construct(
        private CharacterRepository $characters,
        private DuelRepository $duels,
        private PlayerNicks $nicks,
        private FightEngine $engine,
        private RewardPolicy $rewards,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws CharacterNotFound
     * @throws OpponentNotFound
     * @throws SelfDuel
     * @throws RematchTooSoon
     * @throws InsufficientFightPoints
     */
    public function __invoke(DuelCommand $command): DuelView
    {
        $now = $this->clock->now();
        $userId = UserId::fromString($command->userId);
        $attacker = $this->characters->ofUserId($userId) ?? throw CharacterNotFound::forUser($userId);
        $defender = $this->opponentOf($attacker, $command->opponentId);
        $this->assertRematchAllowed($attacker, $defender, $now);

        $attacker->spendFightPoints(CombatBalance::FIGHT_POINT_COST, $now);
        $attackerFighter = Combatants::fighterOf($attacker, $this->nicks->nickOf($userId));
        $defenderFighter = Combatants::fighterOf($defender, $this->nicks->nickOf($defender->userId()));
        $result = $this->engine->fight($attackerFighter, $defenderFighter);
        $reward = $this->rewards->forDuel($result, $attackerFighter, $defenderFighter);

        $level = ['before' => $attacker->level()->value()];
        $medals = ['before' => $attacker->wallet()->medals()];
        self::award($attacker, $defender, $reward);
        $level['after'] = $attacker->level()->value();
        $medals['after'] = $attacker->wallet()->medals();

        $this->characters->save($attacker);
        $this->characters->save($defender);
        $this->duels->save(Duel::record(
            $this->duels->nextIdentity(),
            Combatants::idOf($attacker),
            Combatants::idOf($defender),
            $result,
            $medals['after'] - $medals['before'],
            $now,
        ));

        return self::view($attackerFighter, $defenderFighter, $defender, $result, $reward, $level, $medals);
    }

    private function opponentOf(Character $attacker, string $opponentId): Character
    {
        $defenderId = CharacterId::fromString($opponentId);
        if ($attacker->id()->equals($defenderId)) {
            throw SelfDuel::create();
        }

        return $this->characters->ofId($defenderId) ?? throw OpponentNotFound::withId($opponentId);
    }

    private function assertRematchAllowed(Character $attacker, Character $defender, \DateTimeImmutable $now): void
    {
        $minutesLeft = $this->duels->latestBetween(Combatants::idOf($attacker), Combatants::idOf($defender))?->minutesUntilRematch($now) ?? 0;
        if ($minutesLeft > 0) {
            throw RematchTooSoon::inMinutes($minutesLeft);
        }
    }

    private static function award(Character $attacker, Character $defender, Reward $reward): void
    {
        $attacker->gainExperience($reward->experience);
        $attacker->earnOnions($reward->onions);
        $attacker->changeMedals($reward->medals);
        $defender->changeMedals($reward->defenderMedals);
    }

    /**
     * @param array{before: int, after: int} $level
     * @param array{before: int, after: int} $medals
     */
    private static function view(Fighter $attacker, Fighter $defender, Character $opponent, FightResult $result, Reward $reward, array $level, array $medals): DuelView
    {
        return new DuelView(
            $attacker->toArray(),
            ['id' => $opponent->id()->toString(), 'look' => Combatants::lookOf($opponent), 'fighter' => $defender->toArray()],
            $result->toArray(),
            ['experience' => $reward->experience, 'onions' => $reward->onions, 'medals' => $medals['after'] - $medals['before']],
            $level,
            $medals,
            CombatBalance::FIGHT_POINT_COST,
        );
    }
}
