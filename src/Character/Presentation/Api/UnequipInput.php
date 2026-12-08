<?php

declare(strict_types=1);

namespace App\Character\Presentation\Api;

use App\Character\Domain\Model\Slot;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class UnequipInput
{
    #[Assert\NotBlank]
    #[Assert\Choice(callback: [Slot::class, 'values'])]
    public ?string $slot = null;

    public mixed $backpackIndex = null;

    #[Assert\Callback]
    public function validateIndex(ExecutionContextInterface $context): void
    {
        if (null !== $this->backpackIndex && !BackpackIndex::isValid($this->backpackIndex)) {
            $context->buildViolation(BackpackIndex::message())->atPath('backpackIndex')->addViolation();
        }
    }

    public function slot(): Slot
    {
        return Slot::from($this->slot ?? throw new \LogicException('Input must be validated before use.'));
    }

    public function backpackIndex(): ?int
    {
        return \is_int($this->backpackIndex) ? $this->backpackIndex : null;
    }
}
