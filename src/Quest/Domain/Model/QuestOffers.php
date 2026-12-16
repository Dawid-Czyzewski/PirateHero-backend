<?php

declare(strict_types=1);

namespace App\Quest\Domain\Model;

use App\Quest\Domain\Exception\QuestOfferNotFound;
use App\Quest\Domain\Service\QuestItemGenerator;
use App\Shared\Domain\Random\RandomIntProvider;

/**
 * @phpstan-import-type QuestOfferData from QuestOffer
 *
 * @phpstan-type QuestOffersData array{serial: int, level: int, offers: list<QuestOfferData>}
 */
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

    public function restocked(int $level, QuestItemGenerator $items, RandomIntProvider $random): self
    {
        $serial = $this->serial + 1;
        $offers = [];
        foreach (QuestProfile::cases() as $index => $profile) {
            $lengths = $profile->lengths();
            $length = 1 === \count($lengths) ? $lengths[0] : $lengths[$random->between(0, \count($lengths) - 1)];
            $templates = QuestCatalog::ofLengthWithout($length, array_map(static fn (QuestOffer $offer): string => $offer->templateKey, $offers));
            $template = $templates[$random->between(0, \count($templates) - 1)];
            $item = QuestProfile::Item === $profile ? $items->roll($level, QuestBalance::itemTierChancePercent($level)) : null;
            $offers[] = QuestOffer::fromTemplate(\sprintf('%d-%d', $serial, $index + 1), $profile, $template, $level, $item);
        }

        return new self($serial, $level, $offers);
    }

    public function cleared(): self
    {
        return new self($this->serial, $this->level, []);
    }

    public function isEmpty(): bool
    {
        return [] === $this->offers;
    }

    public function isStaleFor(int $level): bool
    {
        return $this->isEmpty() || $level !== $this->level;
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
     * @param QuestOffersData $data
     */
    public static function fromArray(array $data): self
    {
        return new self($data['serial'], $data['level'], array_map(QuestOffer::fromArray(...), $data['offers']));
    }

    /**
     * @return QuestOffersData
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
