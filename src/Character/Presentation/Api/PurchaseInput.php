<?php

declare(strict_types=1);

namespace App\Character\Presentation\Api;

use App\Character\Domain\Model\ItemTarget;
use App\Character\Domain\Model\Slot;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class PurchaseInput extends ItemInput
{
    public const BACKPACK = 'backpack';
    public const SLOT = 'slot';

    public mixed $target = null;

    #[Assert\Callback]
    public function validateTarget(ExecutionContextInterface $context): void
    {
        if (null !== $this->target && null === $this->toTarget()) {
            $context->buildViolation('Podaj {"type": "backpack"} z opcjonalnym "index" 0-5 albo {"type": "slot", "slot": "gloves|shorts|shoes|accessory"}.')
                ->atPath('target')
                ->addViolation();
        }
    }

    public function target(): ItemTarget
    {
        return null === $this->target ? ItemTarget::backpack() : ($this->toTarget() ?? throw new \LogicException('Input must be validated before use.'));
    }

    private function toTarget(): ?ItemTarget
    {
        if (!\is_array($this->target)) {
            return null;
        }
        $type = $this->target['type'] ?? null;
        $index = $this->target['index'] ?? null;
        $slot = $this->target['slot'] ?? null;

        return match (true) {
            self::BACKPACK === $type && null === $index => ItemTarget::backpack(),
            self::BACKPACK === $type && BackpackIndex::isValid($index) => ItemTarget::backpack($index),
            self::SLOT === $type && \is_string($slot) && null !== Slot::tryFrom($slot) => ItemTarget::slot(Slot::from($slot)),
            default => null,
        };
    }
}
