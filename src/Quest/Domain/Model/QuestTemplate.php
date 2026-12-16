<?php

declare(strict_types=1);

namespace App\Quest\Domain\Model;

final readonly class QuestTemplate
{
    public function __construct(
        public string $key,
        public QuestCategory $category,
        public QuestLength $length,
        public string $title,
        public string $description,
    ) {
    }
}
