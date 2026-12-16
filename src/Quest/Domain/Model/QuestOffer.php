<?php

declare(strict_types=1);

namespace App\Quest\Domain\Model;

/**
 * @phpstan-import-type QuestRewardData from QuestReward
 *
 * @phpstan-type QuestOfferData array{id: string, templateKey: string, profile: string, category: string, length: string, title: string, description: string, reward: QuestRewardData}
 */
final readonly class QuestOffer
{
    public function __construct(
        public string $id,
        public string $templateKey,
        public QuestProfile $profile,
        public QuestCategory $category,
        public QuestLength $length,
        public string $title,
        public string $description,
        public QuestReward $reward,
    ) {
    }

    public static function fromTemplate(string $id, QuestProfile $profile, QuestTemplate $template, int $level, ?QuestItem $item = null): self
    {
        return new self(
            $id,
            $template->key,
            $profile,
            $template->category,
            $template->length,
            $template->title,
            $template->description,
            QuestReward::forLevel($level, $template->length, $profile, $item),
        );
    }

    public function energyCost(): int
    {
        return $this->length->energyCost();
    }

    /**
     * @param QuestOfferData $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['id'],
            $data['templateKey'],
            QuestProfile::from($data['profile']),
            QuestCategory::from($data['category']),
            QuestLength::from($data['length']),
            $data['title'],
            $data['description'],
            QuestReward::fromArray($data['reward']),
        );
    }

    /**
     * @return QuestOfferData
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'templateKey' => $this->templateKey,
            'profile' => $this->profile->value,
            'category' => $this->category->value,
            'length' => $this->length->value,
            'title' => $this->title,
            'description' => $this->description,
            'reward' => $this->reward->toArray(),
        ];
    }
}
