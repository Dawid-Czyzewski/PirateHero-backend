<?php

declare(strict_types=1);

namespace App\Character\Application\Command\SellItem;

use App\Character\Domain\Model\ItemSource;

final readonly class SellItemCommand
{
    public function __construct(
        public string $userId,
        public ItemSource $source,
    ) {
    }
}
