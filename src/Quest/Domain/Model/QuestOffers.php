<?php

declare(strict_types=1);

namespace App\Quest\Domain\Model;

use App\Quest\Domain\Exception\QuestOfferNotFound;
use App\Shared\Domain\Random\RandomIntProvider;

final readonly class QuestOffers
{
    /**
     * @param list<QuestOffer> $offers
     */
    private function __construct(
        private int $serial,
        private int $level,
        private array $offers,
    ) {
    }

    public static function none(): self
    {
        return new self(0, 0, []);
    }

    public function restocked(int $level, RandomIntProvider $random): self
    {
        $serial = $this->serial + 1;
        $offers = [];
        foreach (QuestLength::cases() as $index => $length) {
            $templates = QuestCatalog::ofLength($length);
            $template = $templates[$random->between(0, \count($templates) - 1)];
            $offers[] = QuestOffer::fromTemplate(\sprintf('%d-%d', $serial, $index + 1), $template, $level);
        }

        return new self($serial, $level, $offers);
    }

    public function cleared(): self
    {
        return new self($this->serial, $this->level, []);
    }

    public function isStaleFor(int $level): bool
    {
        return [] === $this->offers || $level !== $this->level;
    }

    public function offer(string $offerId): QuestOffer
    {
        foreach ($this->offers as $offer) {
            if ($offer->id === $offerId) {
                return $offer;
            }
        }

        throw QuestOfferNotFound::withId($offerId);
    }

    /**
     * @return list<QuestOffer>
     */
    public function all(): array
    {
        return $this->offers;
    }

    public function level(): int
    {
        return $this->level;
    }

    /**
     * @param array{serial: int, level: int, offers: list<array{id: string, templateKey: string, category: string, length: string, title: string, reward: array{experience: int, onions: int}}>} $data
     */
    public static function fromArray(array $data): self
    {
        return new self($data['serial'], $data['level'], array_map(QuestOffer::fromArray(...), $data['offers']));
    }

    /**
     * @return array{serial: int, level: int, offers: list<array{id: string, templateKey: string, category: string, length: string, title: string, reward: array{experience: int, onions: int}}>}
     */
    public function toArray(): array
    {
        return [
            'serial' => $this->serial,
            'level' => $this->level,
            'offers' => array_map(static fn (QuestOffer $offer): array => $offer->toArray(), $this->offers),
        ];
    }
}
