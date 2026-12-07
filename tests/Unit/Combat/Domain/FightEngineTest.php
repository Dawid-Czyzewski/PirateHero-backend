<?php

declare(strict_types=1);

namespace App\Tests\Unit\Combat\Domain;

use App\Combat\Domain\Model\CombatBalance;
use App\Combat\Domain\Model\Fighter;
use App\Combat\Domain\Model\FighterSide;
use App\Combat\Domain\Model\Round;
use App\Combat\Domain\Service\FightEngine;
use App\Tests\Double\Shared\SequenceRandomIntProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FightEngineTest extends TestCase
{
    /**
     * @return iterable<string, array{int, int, int}>
     */
    public static function knownRolls(): iterable
    {
        yield 'weakest roll' => [-20, 13, 10];
        yield 'no variance' => [0, 13, 13];
        yield 'strongest roll' => [20, 13, 16];
        yield 'fresh player low' => [-20, 3, 2];
        yield 'fresh player high' => [20, 3, 4];
    }

    #[DataProvider('knownRolls')]
    public function testDamageIsBasePlusMinusTwentyPercent(int $roll, int $baseDamage, int $expected): void
    {
        $attacker = 13 === $baseDamage ? new Fighter('Brute', 4, 5, 3, 3, 2) : self::fresh('Player');

        self::assertSame($expected, self::engine($roll)->damage($attacker));
    }

    public function testAsksTheRandomPortForTheConfiguredVariance(): void
    {
        $this->expectException(\LogicException::class);

        self::engine(CombatBalance::DAMAGE_VARIANCE_PERCENT + 1)->damage(self::fresh('Player'));
    }

    public function testHigherTechniqueStrikesFirst(): void
    {
        $defender = new Fighter('Cichy', 1, 1, 1, 2, 1);

        $rounds = self::engine(0)->fight(self::fresh('Player'), $defender)->log->rounds();

        self::assertSame(FighterSide::Defender, $rounds[0]->striker);
        self::assertSame(FighterSide::Attacker, $rounds[1]->striker);
    }

    public function testAttackerStrikesFirstOnEqualTechnique(): void
    {
        $rounds = self::engine(0)->fight(self::fresh('Player'), self::fresh('Rival'))->log->rounds();

        self::assertSame(FighterSide::Attacker, $rounds[0]->striker);
    }

    public function testKnocksOutAndLogsEveryBlow(): void
    {
        $result = self::engine(0)->fight(self::fresh('Player'), self::fresh('Rival'));
        $last = $result->log->rounds()[$result->log->count() - 1];

        self::assertSame(FighterSide::Attacker, $result->winner);
        self::assertTrue($result->knockout);
        self::assertSame(9, $result->log->count());
        self::assertSame(0, $last->defenderHp);
        self::assertSame(3, $last->attackerHp);
        self::assertSame(
            [[1, 'attacker', 3, 15, 12], [2, 'defender', 3, 12, 12]],
            array_map(
                static fn (Round $round): array => [$round->number, $round->striker->value, $round->damage, $round->attackerHp, $round->defenderHp],
                \array_slice($result->log->rounds(), 0, 2),
            ),
        );
    }

    public function testDefenderCanKnockOutTheAttacker(): void
    {
        $result = self::engine(0)->fight(self::fresh('Player'), new Fighter('Brute', 1, 5, 1, 1, 1));

        self::assertSame(FighterSide::Defender, $result->winner);
        self::assertTrue($result->knockout);
        self::assertSame(0, $result->log->rounds()[$result->log->count() - 1]->attackerHp);
    }

    public function testStopsAfterTwentyRounds(): void
    {
        $tank = new Fighter('Wall', 1, 1, 50, 1, 1);

        $result = self::engine(0)->fight($tank, $tank);

        self::assertSame(CombatBalance::MAX_ROUNDS, $result->log->count());
        self::assertFalse($result->knockout);
    }

    public function testDecidesOnRemainingHpPercentageNotAbsoluteHp(): void
    {
        $attacker = new Fighter('Player', 1, 3, 5, 1, 1);
        $defender = new Fighter('Kloc', 1, 1, 10, 1, 1);

        $result = self::engine(0)->fight($attacker, $defender);
        $last = $result->log->rounds()[$result->log->count() - 1];

        self::assertFalse($result->knockout);
        self::assertSame([25, 35], [$last->attackerHp, $last->defenderHp]);
        self::assertSame(FighterSide::Attacker, $result->winner);
    }

    public function testAttackerWinsAnEvenDecision(): void
    {
        $tank = new Fighter('Wall', 1, 1, 50, 1, 1);

        self::assertSame(FighterSide::Attacker, self::engine(0)->fight($tank, $tank)->winner);
    }

    public function testResultIsReadyForTheFrontend(): void
    {
        $data = self::engine(0)->fight(self::fresh('Player'), self::fresh('Rival'))->toArray();

        self::assertSame('attacker', $data['winner']);
        self::assertTrue($data['knockout']);
        self::assertSame(['number' => 1, 'striker' => 'attacker', 'damage' => 3, 'attackerHp' => 15, 'defenderHp' => 12], $data['rounds'][0]);
    }

    private static function engine(int $roll): FightEngine
    {
        return new FightEngine(SequenceRandomIntProvider::always($roll));
    }

    private static function fresh(string $name): Fighter
    {
        return new Fighter($name, 1, 1, 1, 1, 1);
    }
}
