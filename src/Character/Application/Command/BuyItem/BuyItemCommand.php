<?php

declare(strict_types=1);

namespace App\Character\Application\Command\BuyItem;

use App\Character\Domain\Model\ItemTarget;

final readonly class BuyItemCommand
{
    public function __construct(
        public string $userId,
        public string $itemId,
        public ?ItemTarget $target = null,
    ) {
    }
}
