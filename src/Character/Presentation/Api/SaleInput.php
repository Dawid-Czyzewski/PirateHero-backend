<?php

declare(strict_types=1);

namespace App\Character\Presentation\Api;

use App\Character\Domain\Model\ItemSource;
use App\Character\Domain\Model\Slot;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class SaleInput
{
    public const BACKPACK = 'backpack';
    public const SLOT = 'slot';

    #[Assert\NotNull]
    public mixed $source = null;

    #[Assert\Callback]
    public function validateSource(ExecutionContextInterface $context): void
    {
        if (null !== $this->source && null === $this->toSource()) {
            $context->buildViolation('Podaj {"type": "backpack", "index": N} albo {"type": "slot", "slot": "gloves|shorts|shoes|accessory"}.')
                ->atPath('source')
                ->addViolation();
        }
    }

    public function itemSource(): ItemSource
    {
        return $this->toSource() ?? throw new \LogicException('Input must be validated before use.');
    }

    private function toSource(): ?ItemSource
    {
        if (!\is_array($this->source)) {
            return null;
        }
        $type = $this->source['type'] ?? null;
        $index = $this->source['index'] ?? null;
        $slot = $this->source['slot'] ?? null;

        return match (true) {
            self::BACKPACK === $type && BackpackIndex::isValid($index) => ItemSource::backpack($index),
            self::SLOT === $type && \is_string($slot) && null !== Slot::tryFrom($slot) => ItemSource::slot(Slot::from($slot)),
            default => null,
        };
    }
}
