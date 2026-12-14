<?php

declare(strict_types=1);

namespace App\Tests\Unit\Quest\Application;

use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Domain\Exception\InsufficientGoldTeeth;
use App\Character\Domain\Model\Appearance;
use App\Character\Domain\Model\Character;
use App\Character\Domain\Model\CharacterId;
use App\Quest\Application\Board\QuestBoards;
use App\Quest\Application\Board\QuestSettings;
use App\Quest\Application\Command\ClaimQuest\ClaimQuestCommand;
use App\Quest\Application\Command\ClaimQuest\ClaimQuestHandler;
use App\Quest\Application\Command\RerollQuests\RerollQuestsCommand;
use App\Quest\Application\Command\RerollQuests\RerollQuestsHandler;
use App\Quest\Application\Command\StartQuest\StartQuestCommand;
use App\Quest\Application\Command\StartQuest\StartQuestHandler;
use App\Quest\Application\Query\GetQuestBoard\GetQuestBoardHandler;
use App\Quest\Application\Query\GetQuestBoard\GetQuestBoardQuery;
use App\Quest\Domain\Exception\NoActiveQuest;
use App\Quest\Domain\Exception\QuestAlreadyActive;
use App\Quest\Domain\Exception\QuestStillInProgress;
use App\Quest\Domain\Model\QuestBalance;
use App\Quest\Domain\Model\QuestBoardId;
use App\Quest\Domain\Model\QuestLength;
use App\Quest\Domain\Model\QuestReward;
use App\Shared\Domain\Model\UserId;
use App\Tests\Double\Character\InMemoryCharacterRepository;
use App\Tests\Double\Quest\InMemoryQuestBoardRepository;
use App\Tests\Double\Shared\SequenceRandomIntProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

final class QuestHandlersTest extends TestCase
{
    private const USER_ID = '01a1a31d-3df0-7194-80d3-f04533ffb060';
    private const CHARACTER_ID = '01a1a3a0-0000-7000-8000-000000000001';

    private InMemoryCharacterRepository $characters;
    private InMemoryQuestBoardRepository $boards;
    private MockClock $clock;
    private QuestSettings $settings;

    protected function setUp(): void
    {
        $this->characters = new InMemoryCharacterRepository();
        $this->boards = new InMemoryQuestBoardRepository();
        $this->clock = new MockClock(new \DateTimeImmutable('2026-12-13 12:00:00', new \DateTimeZone('UTC')));
        $this->settings = new QuestSettings(1.0);
        $this->characters->save(Character::create(CharacterId::fromString(self::CHARACTER_ID), UserId::fromString(self::USER_ID), new Appearance(0, 0, 0, 0, 0), $this->clock->now()));
    }

    public function testFirstLookOpensAndSavesABoardForTheCharacterLevel(): void
    {
        $view = $this->getBoard()(new GetQuestBoardQuery(self::USER_ID));

        self::assertSame(['short', 'medium', 'long'], array_column($view->offers, 'length'));
        self::assertSame([120, 600, 1800], array_column($view->offers, 'durationSeconds'));
        self::assertSame(QuestReward::forLevel(1, QuestLength::Long)->toArray(), $view->offers[2]['reward']);
        self::assertNull($view->active);
        self::assertSame(['promotion', 'security', 'training', 'media'], $view->categories);
        self::assertSame(QuestBalance::REROLL_GOLD_TEETH, $view->rerollCost);
        self::assertTrue($view->canReroll);
        self::assertNotNull($this->boards->ofId(QuestBoardId::fromString(self::CHARACTER_ID)));
    }

    public function testBoardRequiresACharacter(): void
    {
        $this->expectException(CharacterNotFound::class);

        $this->getBoard()(new GetQuestBoardQuery('01a1a31d-3df0-7194-80d3-f04533ffb069'));
    }

    public function testStartingCostsNeitherStaminaNorFightPoints(): void
    {
        $view = $this->startHandler()(new StartQuestCommand(self::USER_ID, '1-2'));

        self::assertSame(['1-1', '1-2', '1-3'], array_column($view->offers, 'id'));
        self::assertNotNull($view->active);
        self::assertSame('1-2', $view->active['id']);
        self::assertSame('2026-12-13T12:00:00+00:00', $view->active['startedAt']);
        self::assertSame('2026-12-13T12:10:00+00:00', $view->active['endsAt']);
        self::assertSame(600, $view->active['remainingSeconds']);
        self::assertFalse($view->active['claimable']);
        self::assertFalse($view->canReroll);

        $character = $this->character();
        self::assertSame(100, $character->stamina()->current($this->clock->now()));
        self::assertSame(10, $character->fightPoints()->current($this->clock->now()));
    }

    public function testRemainingTimeFollowsTheServerClock(): void
    {
        $this->startHandler()(new StartQuestCommand(self::USER_ID, '1-1'));
        $this->clock->sleep(90);

        $view = $this->getBoard()(new GetQuestBoardQuery(self::USER_ID));

        self::assertNotNull($view->active);
        self::assertSame(30, $view->active['remainingSeconds']);
        self::assertFalse($view->active['claimable']);
    }

    public function testCannotStartASecondQuest(): void
    {
        $this->startHandler()(new StartQuestCommand(self::USER_ID, '1-1'));

        $this->expectException(QuestAlreadyActive::class);

        $this->startHandler()(new StartQuestCommand(self::USER_ID, '1-2'));
    }

    public function testClaimingTooEarlyAwardsNothing(): void
    {
        $this->startHandler()(new StartQuestCommand(self::USER_ID, '1-1'));
        $this->clock->sleep(119);

        try {
            $this->claimHandler()(new ClaimQuestCommand(self::USER_ID));
            self::fail('Expected the quest to be still in progress.');
        } catch (QuestStillInProgress $error) {
            self::assertSame(1, $error->remainingSeconds);
        }

        self::assertSame(0, $this->character()->experience()->points());
        self::assertSame(100, $this->character()->wallet()->onions());
    }

    public function testClaimingWithoutAQuestFails(): void
    {
        $this->expectException(NoActiveQuest::class);

        $this->claimHandler()(new ClaimQuestCommand(self::USER_ID));
    }

    public function testClaimAwardsTheRewardAndRollsNewOffers(): void
    {
        $this->startHandler()(new StartQuestCommand(self::USER_ID, '1-3'));
        $this->clock->sleep(1800);

        $view = $this->claimHandler()(new ClaimQuestCommand(self::USER_ID));

        self::assertSame(['experience' => 16, 'onions' => 12], $view->reward);
        self::assertSame(['before' => 1, 'after' => 1], $view->level);
        self::assertNull($view->quests->active);
        self::assertSame(['2-1', '2-2', '2-3'], array_column($view->quests->offers, 'id'));
        self::assertSame(16, $this->character()->experience()->points());
        self::assertSame(112, $this->character()->wallet()->onions());
    }

    public function testClaimCanLevelUpAndNewOffersFollowTheNewLevel(): void
    {
        $this->character()->gainExperience(90);
        $this->startHandler()(new StartQuestCommand(self::USER_ID, '1-3'));
        $this->clock->sleep(1800);

        $view = $this->claimHandler()(new ClaimQuestCommand(self::USER_ID));

        self::assertSame(['before' => 1, 'after' => 2], $view->level);
        self::assertSame(2, $this->character()->level()->value());
        self::assertSame(6, $this->character()->experience()->points());
        self::assertSame(QuestReward::forLevel(2, QuestLength::Long)->toArray(), $view->quests->offers[2]['reward']);
    }

    public function testDurationScaleShortensQuestsForDevelopment(): void
    {
        $this->settings = new QuestSettings(0.01);

        $view = $this->startHandler()(new StartQuestCommand(self::USER_ID, '1-3'));
        self::assertNotNull($view->active);
        self::assertSame(18, $view->active['durationSeconds']);
        $this->clock->sleep(18);

        self::assertSame(['experience' => 16, 'onions' => 12], $this->claimHandler()(new ClaimQuestCommand(self::USER_ID))->reward);
    }

    public function testRejectsANonPositiveDurationScale(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new QuestSettings(0.0);
    }

    public function testRerollCostsOneGoldToothAndRollsNewOffers(): void
    {
        $this->getBoard()(new GetQuestBoardQuery(self::USER_ID));

        $view = $this->rerollHandler()(new RerollQuestsCommand(self::USER_ID));

        self::assertSame(['2-1', '2-2', '2-3'], array_column($view->offers, 'id'));
        self::assertSame(9, $this->character()->wallet()->goldTeeth());
    }

    public function testCannotRerollDuringAQuestAndKeepsTheGoldTeeth(): void
    {
        $this->startHandler()(new StartQuestCommand(self::USER_ID, '1-1'));

        try {
            $this->rerollHandler()(new RerollQuestsCommand(self::USER_ID));
            self::fail('Expected an active quest.');
        } catch (QuestAlreadyActive) {
        }

        self::assertSame(10, $this->character()->wallet()->goldTeeth());
    }

    public function testCannotRerollWithoutGoldTeeth(): void
    {
        $this->character()->spendGoldTeeth(10);

        $this->expectException(InsufficientGoldTeeth::class);

        $this->rerollHandler()(new RerollQuestsCommand(self::USER_ID));
    }

    private function character(): Character
    {
        $character = $this->characters->ofUserId(UserId::fromString(self::USER_ID));
        self::assertNotNull($character);

        return $character;
    }

    private function boards(): QuestBoards
    {
        return new QuestBoards($this->characters, $this->boards, SequenceRandomIntProvider::always(0));
    }

    private function getBoard(): GetQuestBoardHandler
    {
        return new GetQuestBoardHandler($this->boards(), $this->settings, $this->clock);
    }

    private function startHandler(): StartQuestHandler
    {
        return new StartQuestHandler($this->boards(), $this->settings, $this->clock);
    }

    private function claimHandler(): ClaimQuestHandler
    {
        return new ClaimQuestHandler($this->boards(), $this->settings, $this->clock);
    }

    private function rerollHandler(): RerollQuestsHandler
    {
        return new RerollQuestsHandler($this->boards(), $this->settings, $this->clock);
    }
}
