<?php

declare(strict_types=1);

namespace App\Quest\Application\Query\GetQuestBoard;

use App\Quest\Domain\Model\ActiveQuest;
use App\Quest\Domain\Model\QuestBalance;
use App\Quest\Domain\Model\QuestBoard;
use App\Quest\Domain\Model\QuestCategory;
use App\Quest\Domain\Model\QuestOffer;

final readonly class QuestBoardView
{
    /**
     * @param list<array{id: string, category: string, length: string, title: string, durationSeconds: int, reward: array{experience: int, onions: int}}>                                                                           $offers
     * @param array{id: string, category: string, length: string, title: string, durationSeconds: int, reward: array{experience: int, onions: int}, startedAt: string, endsAt: string, remainingSeconds: int, claimable: bool}|null $active
     * @param list<string>                                                                                                                                                                                                          $categories
     */
    public function __construct(
        public array $offers,
        public ?array $active,
        public array $categories,
        public int $rerollCost,
        public bool $canReroll,
    ) {
    }

    public static function fromBoard(QuestBoard $board, \DateTimeImmutable $now, float $durationScale): self
    {
        $active = $board->active();

        return new self(
            array_map(static fn (QuestOffer $offer): array => self::offer($offer, $durationScale), $board->offers()->all()),
            null === $active ? null : self::active($active, $now, $durationScale),
            array_map(static fn (QuestCategory $category): string => $category->value, QuestCategory::cases()),
            QuestBalance::REROLL_GOLD_TEETH,
            $board->canReroll(),
        );
    }

    /**
     * @return array{offers: list<array{id: string, category: string, length: string, title: string, durationSeconds: int, reward: array{experience: int, onions: int}}>, active: array{id: string, category: string, length: string, title: string, durationSeconds: int, reward: array{experience: int, onions: int}, startedAt: string, endsAt: string, remainingSeconds: int, claimable: bool}|null, categories: list<string>, rerollCost: int, canReroll: bool}
     */
    public function toArray(): array
    {
        return [
            'offers' => $this->offers,
            'active' => $this->active,
            'categories' => $this->categories,
            'rerollCost' => $this->rerollCost,
            'canReroll' => $this->canReroll,
        ];
    }

    /**
     * @return array{id: string, category: string, length: string, title: string, durationSeconds: int, reward: array{experience: int, onions: int}}
     */
    private static function offer(QuestOffer $offer, float $durationScale): array
    {
        return [
            'id' => $offer->id,
            'category' => $offer->category->value,
            'length' => $offer->length->value,
            'title' => $offer->title,
            'durationSeconds' => $offer->length->scaledSeconds($durationScale),
            'reward' => $offer->reward->toArray(),
        ];
    }

    /**
     * @return array{id: string, category: string, length: string, title: string, durationSeconds: int, reward: array{experience: int, onions: int}, startedAt: string, endsAt: string, remainingSeconds: int, claimable: bool}
     */
    private static function active(ActiveQuest $active, \DateTimeImmutable $now, float $durationScale): array
    {
        return [
            ...self::offer($active->offer, $durationScale),
            'durationSeconds' => $active->endsAt->getTimestamp() - $active->startedAt->getTimestamp(),
            'startedAt' => $active->startedAt->format(\DateTimeInterface::ATOM),
            'endsAt' => $active->endsAt->format(\DateTimeInterface::ATOM),
            'remainingSeconds' => $active->remainingSeconds($now),
            'claimable' => $active->isFinished($now),
        ];
    }
}
