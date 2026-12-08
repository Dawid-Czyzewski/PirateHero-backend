<?php

declare(strict_types=1);

namespace App\Character\Presentation\Api;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class EquipInput
{
    #[Assert\NotNull]
    public mixed $backpackIndex = null;

    #[Assert\Callback]
    public function validateIndex(ExecutionContextInterface $context): void
    {
        if (null !== $this->backpackIndex && !BackpackIndex::isValid($this->backpackIndex)) {
            $context->buildViolation(BackpackIndex::message())->atPath('backpackIndex')->addViolation();
        }
    }

    public function backpackIndex(): int
    {
        return \is_int($this->backpackIndex) ? $this->backpackIndex : throw new \LogicException('Input must be validated before use.');
    }
}
