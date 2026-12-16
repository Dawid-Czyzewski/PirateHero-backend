<?php

declare(strict_types=1);

namespace App\Quest\Application\Query\GetQuestBoard;

use App\Quest\Application\Board\PlayerQuests;
use App\Quest\Application\Reward\QuestItemReward;
use App\Quest\Domain\Model\ActiveQuest;
use App\Quest\Domain\Model\QuestCategory;
use App\Quest\Domain\Model\QuestOffer;

/**
 * @phpstan-import-type QuestItemView from QuestItemReward
 *
 * @phpstan-type QuestOfferView array{id: string, profile: string, category: string, length: string, title: string, description: string, durationSeconds: int, energyCost: int, xpReward: int, onionsReward: int, itemReward: QuestItemView|null}
 * @phpstan-type ActiveQuestView array{id: string, profile: string, category: string, length: string, title: string, description: string, durationSeconds: int, energyCost: int, xpReward: int, onionsReward: int, itemReward: QuestItemView|null, startedAt: string, endsAt: string, remainingSeconds: int, claimable: bool, speedUpCost: int}
 * @phpstan-type QuestEnergyView array{current: int, max: int, secondsToNextPoint: int|null}
 */
final readonly class QuestBoardView
{
    /**
     * @param list<QuestOfferView> $offers
     * @param ActiveQuestView|null $active
     * @param QuestEnergyView      $energy
     * @param list<string>         $categories
     */
    public function __construct(
        public array $offers,
        public ?array $active,
        public array $energy,
        public array $categories,
    ) {
    }

    public static function of(PlayerQuests $player, \DateTimeImmutable $now, float $durationScale): self
    {
        $active = $player->board->active();
        $energy = $player->character->questEnergy();

        return new self(
            array_map(static fn (QuestOffer $offer): array => self::offer($offer, $durationScale), $player->board->offers()->all()),
            null === $active ? null : self::active($active, $now, $durationScale),
            ['current' => $energy->current($now), 'max' => $energy::max(), 'secondsToNextPoint' => $energy->secondsToNextPoint($now)],
            array_map(static fn (QuestCategory $category): string => $category->value, QuestCategory::cases()),
        );
    }

    /**
     * @return array{offers: list<QuestOfferView>, active: ActiveQuestView|null, energy: QuestEnergyView, categories: list<string>}
     */
    public function toArray(): array
    {
        return [
            'offers' => $this->offers,
            'active' => $this->active,
            'energy' => $this->energy,
            'categories' => $this->categories,
        ];
    }

    /**
     * @return QuestOfferView
     */
    private static function offer(QuestOffer $offer, float $durationScale): array
    {
        return [
            'id' => $offer->id,
            'profile' => $offer->profile->value,
            'category' => $offer->category->value,
            'length' => $offer->length->value,
            'title' => $offer->title,
            'description' => $offer->description,
            'durationSeconds' => $offer->length->scaledSeconds($durationScale),
            'energyCost' => $offer->energyCost(),
            'xpReward' => $offer->reward->experience,
            'onionsReward' => $offer->reward->onions,
            'itemReward' => QuestItemReward::viewOf($offer),
        ];
    }

    /**
     * @return ActiveQuestView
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
            'speedUpCost' => $active->speedUpCost($now),
        ];
    }
}
