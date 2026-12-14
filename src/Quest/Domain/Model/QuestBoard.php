<?php

declare(strict_types=1);

namespace App\Quest\Domain\Model;

use App\Quest\Domain\Exception\NoActiveQuest;
use App\Quest\Domain\Exception\QuestAlreadyActive;
use App\Quest\Domain\Exception\QuestStillInProgress;
use App\Shared\Domain\Random\RandomIntProvider;

class QuestBoard
{
    private function __construct(
        private readonly QuestBoardId $id,
        private QuestOffers $offers,
        private ?ActiveQuest $active,
    ) {
    }

    public static function open(QuestBoardId $id, int $level, RandomIntProvider $random): self
    {
        return new self($id, QuestOffers::none()->restocked($level, $random), null);
    }

    public function id(): QuestBoardId
    {
        return $this->id;
    }

    public function offers(): QuestOffers
    {
        return $this->offers;
    }

    public function active(): ?ActiveQuest
    {
        return $this->active;
    }

    public function restockIfStale(int $level, RandomIntProvider $random): void
    {
        if (null === $this->active && $this->offers->isStaleFor($level)) {
            $this->offers = $this->offers->restocked($level, $random);
        }
    }

    public function start(string $offerId, \DateTimeImmutable $now, float $durationScale): ActiveQuest
    {
        $this->assertIdle();
        $this->active = ActiveQuest::start($this->offers->offer($offerId), $now, $durationScale);

        return $this->active;
    }

    public function claim(\DateTimeImmutable $now): QuestReward
    {
        $active = $this->active ?? throw NoActiveQuest::create();
        if (!$active->isFinished($now)) {
            throw QuestStillInProgress::endingIn($active->remainingSeconds($now));
        }
        $this->active = null;
        $this->offers = $this->offers->cleared();

        return $active->offer->reward;
    }

    public function reroll(int $level, RandomIntProvider $random): void
    {
        $this->assertIdle();
        $this->offers = $this->offers->restocked($level, $random);
    }

    public function canReroll(): bool
    {
        return null === $this->active;
    }

    private function assertIdle(): void
    {
        if (null !== $this->active) {
            throw QuestAlreadyActive::create();
        }
    }
}
