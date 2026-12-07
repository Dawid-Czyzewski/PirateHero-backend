<?php

declare(strict_types=1);

namespace App\Character\Presentation\Api\Output;

final readonly class CharacterStatBreakdown
{
    public function __construct(
        public StatValue $strength,
        public StatValue $endurance,
        public StatValue $technique,
        public StatValue $charisma,
    ) {
    }

    /**
     * @param array{strength: array{base: int, items: int, total: int}, endurance: array{base: int, items: int, total: int}, technique: array{base: int, items: int, total: int}, charisma: array{base: int, items: int, total: int}} $stats
     */
    public static function fromView(array $stats): self
    {
        return new self(
            new StatValue(...$stats['strength']),
            new StatValue(...$stats['endurance']),
            new StatValue(...$stats['technique']),
            new StatValue(...$stats['charisma']),
        );
    }
}
