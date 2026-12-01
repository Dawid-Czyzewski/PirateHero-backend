<?php

declare(strict_types=1);

namespace App\Character\Presentation\Api;

use Symfony\Component\Validator\Constraints as Assert;

final class ItemInput
{
    #[Assert\NotBlank]
    #[Assert\Type('string')]
    public mixed $itemId = null;

    public function itemId(): string
    {
        return \is_string($this->itemId) ? $this->itemId : throw new \LogicException('Input must be validated before use.');
    }
}
