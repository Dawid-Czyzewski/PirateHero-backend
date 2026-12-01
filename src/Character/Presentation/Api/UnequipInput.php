<?php

declare(strict_types=1);

namespace App\Character\Presentation\Api;

use App\Character\Domain\Model\Slot;
use Symfony\Component\Validator\Constraints as Assert;

final class UnequipInput
{
    #[Assert\NotBlank]
    #[Assert\Choice(callback: [Slot::class, 'values'])]
    public ?string $slot = null;

    public function slot(): Slot
    {
        return Slot::from($this->slot ?? throw new \LogicException('Input must be validated before use.'));
    }
}
