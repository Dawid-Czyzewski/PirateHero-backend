<?php

declare(strict_types=1);

namespace App\Quest\Domain\Model;

/**
 * @phpstan-import-type QuestOfferData from QuestOffer
 *
 * @phpstan-type ActiveQuestData array{offer: QuestOfferData, startedAt: string, endsAt: string}
 */
final readonly class ActiveQuest
{
    public function __construct(
        public QuestOffer $offer,
        public \DateTimeImmutable $startedAt,
        public \DateTimeImmutable $endsAt,
    ) {
    }

    public static function start(QuestOffer $offer, \DateTimeImmutable $now, float $durationScale): self
    {
        return new self($offer, $now, $now->modify(\sprintf('+%d seconds', $offer->length->scaledSeconds($durationScale))));
    }

    public function finishedAt(\DateTimeImmutable $now): self
    {
        return new self($this->offer, $this->startedAt, $now);
    }

    public function remainingSeconds(\DateTimeImmutable $now): int
    {
        return max(0, $this->endsAt->getTimestamp() - $now->getTimestamp());
    }

    public function isFinished(\DateTimeImmutable $now): bool
    {
        return 0 === $this->remainingSeconds($now);
    }

    public function speedUpCost(\DateTimeImmutable $now): int
    {
        return (int) ceil($this->remainingSeconds($now) / QuestBalance::SPEED_UP_SECONDS_PER_GOLD_TOOTH);
    }

    /**
     * @param ActiveQuestData $data
     */
    public static function fromArray(array $data): self
    {
        return new self(QuestOffer::fromArray($data['offer']), new \DateTimeImmutable($data['startedAt']), new \DateTimeImmutable($data['endsAt']));
    }

    /**
     * @return ActiveQuestData
     */
    public function toArray(): array
    {
        return [
            'offer' => $this->offer->toArray(),
            'startedAt' => $this->startedAt->format(\DateTimeInterface::ATOM),
            'endsAt' => $this->endsAt->format(\DateTimeInterface::ATOM),
        ];
    }
}
