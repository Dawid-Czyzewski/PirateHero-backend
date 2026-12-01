<?php

declare(strict_types=1);

namespace App\Character\Presentation\Api\Output;

use App\Character\Application\Item\ItemView;

final readonly class CharacterEquipment
{
    public function __construct(
        public ?ItemOutput $gloves,
        public ?ItemOutput $shorts,
        public ?ItemOutput $shoes,
        public ?ItemOutput $accessory,
    ) {
    }

    /**
     * @param array<string, ItemView|null> $equipment
     */
    public static function fromViews(array $equipment): self
    {
        return new self(
            ItemOutput::fromNullableView($equipment['gloves'] ?? null),
            ItemOutput::fromNullableView($equipment['shorts'] ?? null),
            ItemOutput::fromNullableView($equipment['shoes'] ?? null),
            ItemOutput::fromNullableView($equipment['accessory'] ?? null),
        );
    }
}
