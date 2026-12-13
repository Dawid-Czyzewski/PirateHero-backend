<?php

declare(strict_types=1);

namespace App\Quest\Domain\Model;

final readonly class QuestOffer
{
    public function __construct(
        public string $id,
        public string $templateKey,
        public QuestCategory $category,
        public QuestLength $length,
        public string $title,
        public QuestReward $reward,
    ) {
    }

    public static function fromTemplate(string $id, QuestTemplate $template, int $level): self
    {
        return new self($id, $template->key, $template->category, $template->length, $template->title, QuestReward::forLevel($level, $template->length));
    }

    /**
     * @param array{id: string, templateKey: string, category: string, length: string, title: string, reward: array{experience: int, onions: int}} $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['id'],
            $data['templateKey'],
            QuestCategory::from($data['category']),
            QuestLength::from($data['length']),
            $data['title'],
            new QuestReward($data['reward']['experience'], $data['reward']['onions']),
        );
    }

    /**
     * @return array{id: string, templateKey: string, category: string, length: string, title: string, reward: array{experience: int, onions: int}}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'templateKey' => $this->templateKey,
            'category' => $this->category->value,
            'length' => $this->length->value,
            'title' => $this->title,
            'reward' => $this->reward->toArray(),
        ];
    }
}
