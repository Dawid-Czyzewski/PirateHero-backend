<?php

declare(strict_types=1);

namespace App\Quest\Domain\Model;

use App\Quest\Domain\Exception\NoActiveQuest;
use App\Quest\Domain\Exception\QuestAlreadyActive;
use App\Quest\Domain\Exception\QuestAlreadyFinished;
use App\Quest\Domain\Exception\QuestStillInProgress;
use App\Quest\Domain\Service\QuestItemGenerator;
use App\Shared\Domain\Random\RandomIntProvider;

class QuestBoard
{
    private function __construct(
        private readonly QuestBoardId $id,
        private QuestOffers $offers,
        private ?ActiveQuest $active,
    ) {
    }

    public static function open(QuestBoardId $id, int $level, QuestItemGenerator $items, RandomIntProvider $random): self
    {
        return new self($id, QuestOffers::none()->restocked($level, $items, $random), null);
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

    public function restockIfStale(int $level, QuestItemGenerator $items, RandomIntProvider $random): void
    {
        if ($this->offers->isEmpty() || (null === $this->active && $this->offers->isStaleFor($level))) {
            $this->offers = $this->offers->restocked($level, $items, $random);
        }
    }

    public function startable(string $offerId): QuestOffer
    {
        if (null !== $this->active) {
            throw QuestAlreadyActive::create();
        }

        return $this->offers->offer($offerId);
    }

    public function start(string $offerId, \DateTimeImmutable $now, float $durationScale): ActiveQuest
    {
        $this->active = ActiveQuest::start($this->startable($offerId), $now, $durationScale);

        return $this->active;
    }

    public function claimable(\DateTimeImmutable $now): QuestOffer
    {
        $active = $this->running();
        if (!$active->isFinished($now)) {
            throw QuestStillInProgress::endingIn($active->remainingSeconds($now));
        }

        return $active->offer;
    }

    public function claim(\DateTimeImmutable $now): QuestReward
    {
        $offer = $this->claimable($now);
        $this->active = null;
        $this->offers = $this->offers->cleared();

        return $offer->reward;
    }

    public function speedUpCost(\DateTimeImmutable $now): int
    {
        $active = $this->running();
        if ($active->isFinished($now)) {
            throw QuestAlreadyFinished::create();
        }

        return $active->speedUpCost($now);
    }

    public function speedUp(\DateTimeImmutable $now): void
    {
        $this->speedUpCost($now);
        $this->active = $this->running()->finishedAt($now);
    }

    private function running(): ActiveQuest
    {
        return $this->active ?? throw NoActiveQuest::create();
    }
}
