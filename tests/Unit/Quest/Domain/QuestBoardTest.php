<?php

declare(strict_types=1);

namespace App\Tests\Unit\Quest\Domain;

use App\Quest\Domain\Exception\NoActiveQuest;
use App\Quest\Domain\Exception\QuestAlreadyActive;
use App\Quest\Domain\Exception\QuestAlreadyFinished;
use App\Quest\Domain\Exception\QuestOfferNotFound;
use App\Quest\Domain\Exception\QuestStillInProgress;
use App\Quest\Domain\Model\ActiveQuest;
use App\Quest\Domain\Model\QuestBalance;
use App\Quest\Domain\Model\QuestBoard;
use App\Quest\Domain\Model\QuestBoardId;
use App\Quest\Domain\Model\QuestCatalog;
use App\Quest\Domain\Model\QuestItem;
use App\Quest\Domain\Model\QuestLength;
use App\Quest\Domain\Model\QuestOffer;
use App\Quest\Domain\Model\QuestOffers;
use App\Quest\Domain\Model\QuestProfile;
use App\Quest\Domain\Model\QuestReward;
use App\Shared\Domain\Random\RandomIntProvider;
use App\Tests\Double\Quest\FixedQuestItemGenerator;
use App\Tests\Double\Shared\SeededRandomIntProvider;
use App\Tests\Double\Shared\SequenceRandomIntProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class QuestBoardTest extends TestCase
{
    private const BOARD_ID = '01a1a3a0-0000-7000-8000-000000000001';
    private const ITEM_QUEST = '1-3';

    private \DateTimeImmutable $now;
    private FixedQuestItemGenerator $items;

    protected function setUp(): void
    {
        $this->now = new \DateTimeImmutable('2026-12-13 12:00:00');
        $this->items = new FixedQuestItemGenerator();
    }

    public function testOpensWithOneQuestOfEachProfileForTheLevel(): void
    {
        $offers = $this->board(level: 3)->offers()->all();

        self::assertSame(QuestProfile::cases(), array_map(static fn (QuestOffer $offer): QuestProfile => $offer->profile, $offers));
        self::assertSame(['1-1', '1-2', '1-3'], self::ids($offers));
        self::assertEquals(QuestReward::forLevel(3, QuestLength::Short, QuestProfile::Experience), $offers[0]->reward);
        self::assertEquals(QuestReward::forLevel(3, QuestLength::Short, QuestProfile::Onions), $offers[1]->reward);
        self::assertEquals(new QuestItem('gloves', 2, 3), $offers[2]->reward->item);
        self::assertSame([QuestBalance::itemTierChancePercent(3)], $this->items->chances);
    }

    public function testPicksLengthsAndTemplatesWithTheRandomRolls(): void
    {
        $offers = $this->board(random: new SequenceRandomIntProvider(1, 2, 0, 1, 3))->offers()->all();

        self::assertSame(QuestCatalog::ofLength(QuestLength::Medium)[2]->key, $offers[0]->templateKey);
        self::assertSame(QuestCatalog::ofLength(QuestLength::Medium)[2]->description, $offers[0]->description);
        self::assertSame(QuestCatalog::ofLength(QuestLength::Short)[1]->key, $offers[1]->templateKey);
        self::assertSame(QuestCatalog::ofLength(QuestLength::Long)[3]->key, $offers[2]->templateKey);
    }

    public function testOffersNeverRepeatAndOnlyLongQuestsGiveItems(): void
    {
        for ($seed = 1; $seed <= 200; ++$seed) {
            $offers = $this->board(random: new SeededRandomIntProvider($seed))->offers()->all();

            self::assertCount(3, array_unique(array_map(static fn (QuestOffer $offer): string => $offer->templateKey, $offers)));
            self::assertNull($offers[0]->reward->item);
            self::assertNull($offers[1]->reward->item);
            self::assertNotNull($offers[2]->reward->item);
            self::assertSame(QuestLength::Long, $offers[2]->length);
        }
    }

    public function testStartingSetsServerTimesAndKeepsTheOffersOnTheBoard(): void
    {
        $board = $this->board();

        $active = $board->start(self::ITEM_QUEST, $this->now, 1.0);

        self::assertSame(self::ITEM_QUEST, $active->offer->id);
        self::assertEquals($this->now, $active->startedAt);
        self::assertEquals($this->now->modify('+1800 seconds'), $active->endsAt);
        self::assertSame(1800, $active->remainingSeconds($this->now));
        self::assertSame($active, $board->active());
        self::assertCount(3, $board->offers()->all());
    }

    public function testDurationScaleShortensTheActiveQuestButNotItsReward(): void
    {
        $board = $this->board();
        $reward = $board->offers()->offer(self::ITEM_QUEST)->reward;

        $active = $board->start(self::ITEM_QUEST, $this->now, 0.01);

        self::assertEquals($this->now->modify('+18 seconds'), $active->endsAt);
        self::assertEquals($reward, $active->offer->reward);
    }

    public function testOnlyOneQuestAtATime(): void
    {
        $board = $this->board();
        $board->start('1-1', $this->now, 1.0);

        $this->expectException(QuestAlreadyActive::class);

        $board->start('1-2', $this->now, 1.0);
    }

    public function testUnknownOfferIsNotFound(): void
    {
        $board = $this->board();

        try {
            $board->start('9-9', $this->now, 1.0);
            self::fail('Expected unknown offer.');
        } catch (QuestOfferNotFound $error) {
            self::assertSame('9-9', $error->offerId);
        }

        self::assertNull($board->active());
    }

    public function testCannotClaimBeforeTheEnd(): void
    {
        $board = $this->board();
        $board->start('1-1', $this->now, 1.0);

        try {
            $board->claim($this->now->modify('+299 seconds'));
            self::fail('Expected the quest to be still in progress.');
        } catch (QuestStillInProgress $error) {
            self::assertSame(1, $error->remainingSeconds);
        }

        self::assertNotNull($board->active());
    }

    public function testClaimingAtTheEndReturnsTheRewardAndFreesTheBoard(): void
    {
        $board = $this->board(level: 10);
        $board->start('1-1', $this->now, 1.0);

        $reward = $board->claim($this->now->modify('+300 seconds'));

        self::assertEquals(QuestReward::forLevel(10, QuestLength::Short, QuestProfile::Experience), $reward);
        self::assertNull($board->active());
        self::assertSame([], $board->offers()->all());
    }

    public function testCannotClaimWithoutAnActiveQuest(): void
    {
        $this->expectException(NoActiveQuest::class);

        $this->board()->claim($this->now);
    }

    public function testRestocksAfterClaimWithNewIds(): void
    {
        $board = $this->board();
        $board->start('1-1', $this->now, 1.0);
        $board->claim($this->now->modify('+5 minutes'));

        $board->restockIfStale(1, $this->items, SequenceRandomIntProvider::always(0));

        self::assertSame(['2-1', '2-2', '2-3'], self::ids($board->offers()->all()));
    }

    public function testRestocksForANewLevelOnlyWhenIdle(): void
    {
        $board = $this->board();

        $board->restockIfStale(1, $this->items, SequenceRandomIntProvider::always(0));
        self::assertSame(1, $board->offers()->level());

        $board->restockIfStale(2, $this->items, SequenceRandomIntProvider::always(0));
        self::assertSame(2, $board->offers()->level());

        $board->start('2-1', $this->now, 1.0);
        $board->restockIfStale(3, $this->items, SequenceRandomIntProvider::always(0));
        self::assertSame(2, $board->offers()->level());
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function speedUpCosts(): iterable
    {
        yield 'right after the start' => [0, 3];
        yield 'twenty minutes and a second left' => [599, 3];
        yield 'exactly twenty minutes left' => [600, 2];
        yield 'ten minutes and a second left' => [1199, 2];
        yield 'exactly ten minutes left' => [1200, 1];
        yield 'one second left' => [1799, 1];
    }

    #[DataProvider('speedUpCosts')]
    public function testSpeedUpCostsAGoldToothForEveryStartedTenMinutes(int $elapsedSeconds, int $cost): void
    {
        $board = $this->board();
        $board->start(self::ITEM_QUEST, $this->now, 1.0);

        self::assertSame($cost, $board->speedUpCost($this->now->modify(\sprintf('+%d seconds', $elapsedSeconds))));
    }

    public function testSpeedUpFinishesTheQuestButLeavesTheRewardToClaim(): void
    {
        $board = $this->board();
        $board->start(self::ITEM_QUEST, $this->now, 1.0);
        $later = $this->now->modify('+60 seconds');

        $board->speedUp($later);

        self::assertTrue($board->active()?->isFinished($later));
        self::assertEquals(QuestReward::forLevel(1, QuestLength::Long, QuestProfile::Item, new QuestItem('gloves', 2, 1)), $board->claim($later));
    }

    public function testCannotSpeedUpAFinishedQuest(): void
    {
        $board = $this->board();
        $board->start('1-1', $this->now, 1.0);

        $this->expectException(QuestAlreadyFinished::class);

        $board->speedUp($this->now->modify('+300 seconds'));
    }

    public function testCannotSpeedUpWithoutAnActiveQuest(): void
    {
        $this->expectException(NoActiveQuest::class);

        $this->board()->speedUp($this->now);
    }

    public function testOffersAndActiveQuestSurviveSerialization(): void
    {
        $board = $this->board(level: 7);
        $offers = $board->offers();
        $active = $board->start(self::ITEM_QUEST, $this->now, 1.0);

        self::assertEquals($offers, QuestOffers::fromArray($offers->toArray()));
        self::assertEquals($active, ActiveQuest::fromArray($active->toArray()));
    }

    private function board(int $level = 1, ?RandomIntProvider $random = null): QuestBoard
    {
        return QuestBoard::open(QuestBoardId::fromString(self::BOARD_ID), $level, $this->items, $random ?? SequenceRandomIntProvider::always(0));
    }

    /**
     * @param list<QuestOffer> $offers
     *
     * @return list<string>
     */
    private static function ids(array $offers): array
    {
        return array_map(static fn (QuestOffer $offer): string => $offer->id, $offers);
    }
}
