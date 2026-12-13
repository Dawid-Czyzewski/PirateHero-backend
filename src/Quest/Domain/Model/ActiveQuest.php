<?php

declare(strict_types=1);

namespace App\Quest\Domain\Model;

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

    public function remainingSeconds(\DateTimeImmutable $now): int
    {
        return max(0, $this->endsAt->getTimestamp() - $now->getTimestamp());
    }

    public function isFinished(\DateTimeImmutable $now): bool
    {
        return 0 === $this->remainingSeconds($now);
    }

    /**
     * @param array{offer: array{id: string, templateKey: string, category: string, length: string, title: string, reward: array{experience: int, onions: int}}, startedAt: string, endsAt: string} $data
     */
    public static function fromArray(array $data): self
    {
        return new self(QuestOffer::fromArray($data['offer']), new \DateTimeImmutable($data['startedAt']), new \DateTimeImmutable($data['endsAt']));
    }

    /**
     * @return array{offer: array{id: string, templateKey: string, category: string, length: string, title: string, reward: array{experience: int, onions: int}}, startedAt: string, endsAt: string}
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
