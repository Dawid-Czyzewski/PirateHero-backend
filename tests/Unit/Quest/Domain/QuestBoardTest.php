<?php

declare(strict_types=1);

namespace App\Tests\Unit\Quest\Domain;

use App\Quest\Domain\Exception\NoActiveQuest;
use App\Quest\Domain\Exception\QuestAlreadyActive;
use App\Quest\Domain\Exception\QuestOfferNotFound;
use App\Quest\Domain\Exception\QuestStillInProgress;
use App\Quest\Domain\Model\ActiveQuest;
use App\Quest\Domain\Model\QuestBoard;
use App\Quest\Domain\Model\QuestBoardId;
use App\Quest\Domain\Model\QuestCatalog;
use App\Quest\Domain\Model\QuestLength;
use App\Quest\Domain\Model\QuestOffer;
use App\Quest\Domain\Model\QuestOffers;
use App\Quest\Domain\Model\QuestReward;
use App\Tests\Double\Shared\SequenceRandomIntProvider;
use PHPUnit\Framework\TestCase;

final class QuestBoardTest extends TestCase
{
    private const BOARD_ID = '01a1a3a0-0000-7000-8000-000000000001';

    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new \DateTimeImmutable('2026-12-13 12:00:00');
    }

    public function testOpensWithOneShortOneMediumAndOneLongOfferForTheLevel(): void
    {
        $offers = $this->board(level: 3)->offers()->all();

        self::assertSame([QuestLength::Short, QuestLength::Medium, QuestLength::Long], array_map(static fn (QuestOffer $offer): QuestLength => $offer->length, $offers));
        self::assertSame(['1-1', '1-2', '1-3'], array_map(static fn (QuestOffer $offer): string => $offer->id, $offers));
        self::assertEquals(QuestReward::forLevel(3, QuestLength::Long), $offers[2]->reward);
        self::assertSame(QuestCatalog::ofLength(QuestLength::Long)[0]->title, $offers[2]->title);
    }

    public function testPicksTemplatesWithTheRandomRolls(): void
    {
        $board = QuestBoard::open(QuestBoardId::fromString(self::BOARD_ID), 1, new SequenceRandomIntProvider(1, 2, 3));
        $offers = $board->offers()->all();

        self::assertSame(QuestCatalog::ofLength(QuestLength::Short)[1]->key, $offers[0]->templateKey);
        self::assertSame(QuestCatalog::ofLength(QuestLength::Medium)[2]->key, $offers[1]->templateKey);
        self::assertSame(QuestCatalog::ofLength(QuestLength::Long)[3]->key, $offers[2]->templateKey);
    }

    public function testStartingSetsServerTimesAndKeepsTheOffersOnTheBoard(): void
    {
        $board = $this->board();

        $active = $board->start('1-2', $this->now, 1.0);

        self::assertSame('1-2', $active->offer->id);
        self::assertEquals($this->now, $active->startedAt);
        self::assertEquals($this->now->modify('+600 seconds'), $active->endsAt);
        self::assertSame(600, $active->remainingSeconds($this->now));
        self::assertSame($active, $board->active());
        self::assertCount(3, $board->offers()->all());
        self::assertFalse($board->canReroll());
    }

    public function testDurationScaleShortensTheActiveQuestButNotItsReward(): void
    {
        $board = $this->board();
        $reward = $board->offers()->offer('1-3')->reward;

        $active = $board->start('1-3', $this->now, 0.01);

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
        self::assertCount(3, $board->offers()->all());
    }

    public function testCannotClaimBeforeTheEnd(): void
    {
        $board = $this->board();
        $board->start('1-1', $this->now, 1.0);

        try {
            $board->claim($this->now->modify('+119 seconds'));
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

        $reward = $board->claim($this->now->modify('+120 seconds'));

        self::assertEquals(QuestReward::forLevel(10, QuestLength::Short), $reward);
        self::assertNull($board->active());
        self::assertSame([], $board->offers()->all());
        self::assertTrue($board->canReroll());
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
        $board->claim($this->now->modify('+2 minutes'));

        $board->restockIfStale(1, SequenceRandomIntProvider::always(0));

        self::assertSame(['2-1', '2-2', '2-3'], array_map(static fn (QuestOffer $offer): string => $offer->id, $board->offers()->all()));
    }

    public function testRestocksForANewLevelOnlyWhenIdle(): void
    {
        $board = $this->board(level: 1);

        $board->restockIfStale(1, SequenceRandomIntProvider::always(0));
        self::assertSame(1, $board->offers()->level());

        $board->restockIfStale(2, SequenceRandomIntProvider::always(0));
        self::assertSame(2, $board->offers()->level());
        self::assertEquals(QuestReward::forLevel(2, QuestLength::Short), $board->offers()->all()[0]->reward);

        $board->start('2-1', $this->now, 1.0);
        $board->restockIfStale(3, SequenceRandomIntProvider::always(0));
        self::assertSame(2, $board->offers()->level());
    }

    public function testRerollRollsNewOffers(): void
    {
        $board = $this->board();

        $board->reroll(4, SequenceRandomIntProvider::always(1));

        $offers = $board->offers()->all();
        self::assertSame(['2-1', '2-2', '2-3'], array_map(static fn (QuestOffer $offer): string => $offer->id, $offers));
        self::assertSame(4, $board->offers()->level());
        self::assertSame(QuestCatalog::ofLength(QuestLength::Short)[1]->key, $offers[0]->templateKey);
    }

    public function testCannotRerollDuringAQuest(): void
    {
        $board = $this->board();
        $board->start('1-1', $this->now, 1.0);

        $this->expectException(QuestAlreadyActive::class);

        $board->reroll(1, SequenceRandomIntProvider::always(0));
    }

    public function testOffersAndActiveQuestSurviveSerialization(): void
    {
        $board = $this->board(level: 7);
        $offers = $board->offers();
        $active = $board->start('1-3', $this->now, 1.0);

        self::assertEquals($offers, QuestOffers::fromArray($offers->toArray()));
        self::assertEquals($active, ActiveQuest::fromArray($active->toArray()));
    }

    private function board(int $level = 1): QuestBoard
    {
        return QuestBoard::open(QuestBoardId::fromString(self::BOARD_ID), $level, SequenceRandomIntProvider::always(0));
    }
}
