<?php

declare(strict_types=1);

namespace App\Character\Presentation\Api;

use App\Character\Domain\Model\Slot;
use Symfony\Component\Validator\Constraints as Assert;

final class PurchaseInput extends ItemInput
{
    public const BACKPACK = 'backpack';

    #[Assert\Choice(callback: 'targets')]
    public mixed $target = null;

    /**
     * @return list<string>
     */
    public static function targets(): array
    {
        return [self::BACKPACK, ...Slot::values()];
    }

    public function target(): ?Slot
    {
        return \is_string($this->target) ? Slot::tryFrom($this->target) : null;
    }
}
