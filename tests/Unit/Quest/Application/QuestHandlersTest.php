<?php

declare(strict_types=1);

namespace App\Tests\Unit\Quest\Application;

use App\Character\Domain\Exception\BackpackFull;
use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Domain\Exception\InsufficientGoldTeeth;
use App\Character\Domain\Exception\InsufficientQuestEnergy;
use App\Character\Domain\Model\Appearance;
use App\Character\Domain\Model\Character;
use App\Character\Domain\Model\CharacterId;
use App\Character\Domain\Model\InventoryBalance;
use App\Character\Domain\Model\Item;
use App\Character\Domain\Model\Slot;
use App\Quest\Application\Board\QuestBoards;
use App\Quest\Application\Board\QuestSettings;
use App\Quest\Application\Command\ClaimQuest\ClaimQuestCommand;
use App\Quest\Application\Command\ClaimQuest\ClaimQuestHandler;
use App\Quest\Application\Command\SpeedUpQuest\SpeedUpQuestCommand;
use App\Quest\Application\Command\SpeedUpQuest\SpeedUpQuestHandler;
use App\Quest\Application\Command\StartQuest\StartQuestCommand;
use App\Quest\Application\Command\StartQuest\StartQuestHandler;
use App\Quest\Application\Query\GetQuestBoard\GetQuestBoardHandler;
use App\Quest\Application\Query\GetQuestBoard\GetQuestBoardQuery;
use App\Quest\Application\Query\GetQuestBoard\QuestBoardView;
use App\Quest\Domain\Exception\NoActiveQuest;
use App\Quest\Domain\Exception\QuestAlreadyActive;
use App\Quest\Domain\Exception\QuestAlreadyFinished;
use App\Quest\Domain\Exception\QuestStillInProgress;
use App\Quest\Domain\Model\QuestBoardId;
use App\Shared\Domain\Model\UserId;
use App\Tests\Double\Character\InMemoryCharacterRepository;
use App\Tests\Double\Quest\FixedQuestItemGenerator;
use App\Tests\Double\Quest\InMemoryQuestBoardRepository;
use App\Tests\Double\Shared\SequenceRandomIntProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

final class QuestHandlersTest extends TestCase
{
    private const USER_ID = '01a1a31d-3df0-7194-80d3-f04533ffb060';
    private const CHARACTER_ID = '01a1a3a0-0000-7000-8000-000000000001';
    private const EXPERIENCE_QUEST = '1-1';
    private const ONIONS_QUEST = '1-2';
    private const ITEM_QUEST = '1-3';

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

    public function testFirstLookOpensAndSavesABoardWithThreeProfiles(): void
    {
        $view = $this->look();

        self::assertSame(['experience', 'onions', 'item'], array_column($view->offers, 'profile'));
        self::assertSame([300, 300, 1800], array_column($view->offers, 'durationSeconds'));
        self::assertSame([5, 5, 20], array_column($view->offers, 'energyCost'));
        self::assertSame([5, 1, 8], array_column($view->offers, 'xpReward'));
        self::assertSame([1, 3, 4], array_column($view->offers, 'onionsReward'));
        self::assertNull($view->offers[0]['itemReward']);
        self::assertSame(['stat' => 'strength', 'value' => 1], $view->offers[2]['itemReward']['bonus'] ?? null);
        self::assertNull($view->active);
        self::assertSame(['current' => 100, 'max' => 100, 'secondsToNextPoint' => null], $view->energy);
        self::assertNotNull($this->boards->ofId(QuestBoardId::fromString(self::CHARACTER_ID)));
    }

    public function testBoardRequiresACharacter(): void
    {
        $this->expectException(CharacterNotFound::class);

        $this->getBoard()(new GetQuestBoardQuery('01a1a31d-3df0-7194-80d3-f04533ffb069'));
    }

    public function testStartingSpendsOnlyQuestEnergyWhichRegenerates(): void
    {
        $view = $this->start(self::ITEM_QUEST);

        self::assertSame(['1-1', '1-2', '1-3'], array_column($view->offers, 'id'));
        self::assertNotNull($view->active);
        self::assertSame(self::ITEM_QUEST, $view->active['id']);
        self::assertSame('2026-12-13T12:00:00+00:00', $view->active['startedAt']);
        self::assertSame('2026-12-13T12:30:00+00:00', $view->active['endsAt']);
        self::assertSame(1800, $view->active['remainingSeconds']);
        self::assertSame(3, $view->active['speedUpCost']);
        self::assertFalse($view->active['claimable']);
        self::assertSame(['current' => 80, 'max' => 100, 'secondsToNextPoint' => 300], $view->energy);

        $character = $this->character();
        self::assertSame(100, $character->stamina()->current($this->clock->now()));
        self::assertSame(10, $character->fightPoints()->current($this->clock->now()));

        $this->clock->sleep(700);
        self::assertSame(['current' => 82, 'max' => 100, 'secondsToNextPoint' => 200], $this->look()->energy);
    }

    public function testCannotStartWithoutEnoughEnergy(): void
    {
        $this->character()->spendQuestEnergy(96, $this->clock->now());

        try {
            $this->start(self::EXPERIENCE_QUEST);
            self::fail('Expected missing quest energy.');
        } catch (InsufficientQuestEnergy $error) {
            self::assertSame(5, $error->cost);
            self::assertSame(4, $error->available);
        }

        $view = $this->look();
        self::assertNull($view->active);
        self::assertSame(4, $view->energy['current']);
    }

    public function testASecondQuestIsRefusedAndCostsNoEnergy(): void
    {
        $this->start(self::EXPERIENCE_QUEST);

        try {
            $this->start(self::ONIONS_QUEST);
            self::fail('Expected an active quest.');
        } catch (QuestAlreadyActive) {
        }

        self::assertSame(95, $this->look()->energy['current']);
    }

    public function testClaimingTooEarlyAwardsNothing(): void
    {
        $this->start(self::EXPERIENCE_QUEST);
        $this->clock->sleep(299);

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

    public function testClaimAwardsTheRewardAndRollsNewQuests(): void
    {
        $this->start(self::ONIONS_QUEST);
        $this->clock->sleep(300);

        $view = $this->claimHandler()(new ClaimQuestCommand(self::USER_ID));

        self::assertSame(['experience' => 1, 'onions' => 3, 'item' => null, 'backpackIndex' => null], $view->reward);
        self::assertSame(['before' => 1, 'after' => 1], $view->level);
        self::assertNull($view->quests->active);
        self::assertSame(['2-1', '2-2', '2-3'], array_column($view->quests->offers, 'id'));
        self::assertSame(1, $this->character()->experience()->points());
        self::assertSame(103, $this->character()->wallet()->onions());
    }

    public function testTheItemLandsInTheFirstFreeBackpackPlace(): void
    {
        $this->character()->receiveItem(self::item('a'));
        $this->character()->receiveItem(self::item('b'));
        $this->character()->moveInBackpack(1, 4);
        $this->start(self::ITEM_QUEST);
        $this->clock->sleep(1800);

        $view = $this->claimHandler()(new ClaimQuestCommand(self::USER_ID));

        self::assertSame(1, $view->reward['backpackIndex']);
        self::assertNotNull($view->reward['item']);
        self::assertSame('quest-1-3', $view->reward['item']['id']);
        $received = $this->character()->backpack()->itemAt(1);
        self::assertSame(['quest-1-3', Slot::Gloves, 2, 1], [$received->id, $received->slot, $received->tier, $received->level]);
    }

    public function testAFullBackpackKeepsTheFinishedQuestToClaimLater(): void
    {
        for ($place = 0; $place < InventoryBalance::BACKPACK_CAPACITY; ++$place) {
            $this->character()->receiveItem(self::item((string) $place));
        }
        $this->start(self::ITEM_QUEST);
        $this->clock->sleep(1800);

        try {
            $this->claimHandler()(new ClaimQuestCommand(self::USER_ID));
            self::fail('Expected a full backpack.');
        } catch (BackpackFull) {
        }

        self::assertTrue($this->look()->active['claimable'] ?? false);
        self::assertSame(0, $this->character()->experience()->points());

        $this->character()->equip(3);
        self::assertSame(3, $this->claimHandler()(new ClaimQuestCommand(self::USER_ID))->reward['backpackIndex']);
    }

    public function testQuestsWithoutAnItemIgnoreAFullBackpack(): void
    {
        for ($place = 0; $place < InventoryBalance::BACKPACK_CAPACITY; ++$place) {
            $this->character()->receiveItem(self::item((string) $place));
        }
        $this->start(self::EXPERIENCE_QUEST);
        $this->clock->sleep(300);

        self::assertSame(5, $this->claimHandler()(new ClaimQuestCommand(self::USER_ID))->reward['experience']);
    }

    public function testClaimCanLevelUpAndNewQuestsFollowTheNewLevel(): void
    {
        $this->character()->gainExperience(97);
        $this->start(self::EXPERIENCE_QUEST);
        $this->clock->sleep(300);

        $view = $this->claimHandler()(new ClaimQuestCommand(self::USER_ID));

        self::assertSame(['before' => 1, 'after' => 2], $view->level);
        self::assertSame(2, $this->character()->level()->value());
        self::assertSame(2, $this->character()->experience()->points());
        self::assertSame(2, $view->quests->offers[2]['itemReward']['level'] ?? null);
    }

    public function testDurationScaleShortensQuestsForDevelopment(): void
    {
        $this->settings = new QuestSettings(0.01);

        $view = $this->start(self::ITEM_QUEST);
        self::assertNotNull($view->active);
        self::assertSame(18, $view->active['durationSeconds']);
        self::assertSame(1, $view->active['speedUpCost']);
        self::assertSame(80, $view->energy['current']);
        $this->clock->sleep(18);

        self::assertSame(8, $this->claimHandler()(new ClaimQuestCommand(self::USER_ID))->reward['experience']);
    }

    public function testRejectsANonPositiveDurationScale(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new QuestSettings(0.0);
    }

    public function testSpeedUpSpendsGoldTeethAndMakesTheQuestClaimable(): void
    {
        $this->start(self::ITEM_QUEST);
        $this->clock->sleep(700);

        $view = $this->speedUpHandler()(new SpeedUpQuestCommand(self::USER_ID));

        self::assertNotNull($view->active);
        self::assertTrue($view->active['claimable']);
        self::assertSame(0, $view->active['remainingSeconds']);
        self::assertSame(0, $view->active['speedUpCost']);
        self::assertSame(8, $this->character()->wallet()->goldTeeth());
        self::assertSame(0, $this->character()->experience()->points());
        self::assertSame(8, $this->claimHandler()(new ClaimQuestCommand(self::USER_ID))->reward['experience']);
    }

    public function testCannotSpeedUpWithoutEnoughGoldTeeth(): void
    {
        $this->character()->spendGoldTeeth(8);
        $this->start(self::ITEM_QUEST);

        try {
            $this->speedUpHandler()(new SpeedUpQuestCommand(self::USER_ID));
            self::fail('Expected missing gold teeth.');
        } catch (InsufficientGoldTeeth $error) {
            self::assertSame(3, $error->price);
        }

        self::assertFalse($this->look()->active['claimable'] ?? true);
        self::assertSame(2, $this->character()->wallet()->goldTeeth());
    }

    public function testSpeedingUpAFinishedQuestCostsNothing(): void
    {
        $this->start(self::EXPERIENCE_QUEST);
        $this->clock->sleep(300);

        try {
            $this->speedUpHandler()(new SpeedUpQuestCommand(self::USER_ID));
            self::fail('Expected a finished quest.');
        } catch (QuestAlreadyFinished) {
        }

        self::assertSame(10, $this->character()->wallet()->goldTeeth());
    }

    private static function item(string $id): Item
    {
        return Item::forLevel($id, Slot::Shoes, 1, 1);
    }

    private function character(): Character
    {
        $character = $this->characters->ofUserId(UserId::fromString(self::USER_ID));
        self::assertNotNull($character);

        return $character;
    }

    private function look(): QuestBoardView
    {
        return $this->getBoard()(new GetQuestBoardQuery(self::USER_ID));
    }

    private function start(string $offerId): QuestBoardView
    {
        return (new StartQuestHandler($this->boards(), $this->settings, $this->clock))(new StartQuestCommand(self::USER_ID, $offerId));
    }

    private function boards(): QuestBoards
    {
        return new QuestBoards($this->characters, $this->boards, new FixedQuestItemGenerator(), SequenceRandomIntProvider::always(0));
    }

    private function getBoard(): GetQuestBoardHandler
    {
        return new GetQuestBoardHandler($this->boards(), $this->settings, $this->clock);
    }

    private function claimHandler(): ClaimQuestHandler
    {
        return new ClaimQuestHandler($this->boards(), $this->settings, $this->clock);
    }

    private function speedUpHandler(): SpeedUpQuestHandler
    {
        return new SpeedUpQuestHandler($this->boards(), $this->settings, $this->clock);
    }
}
