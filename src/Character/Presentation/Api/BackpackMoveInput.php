<?php

declare(strict_types=1);

namespace App\Character\Presentation\Api;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class BackpackMoveInput
{
    #[Assert\NotNull]
    public mixed $from = null;

    #[Assert\NotNull]
    public mixed $to = null;

    #[Assert\Callback]
    public function validateIndexes(ExecutionContextInterface $context): void
    {
        foreach (['from' => $this->from, 'to' => $this->to] as $field => $index) {
            if (null !== $index && !BackpackIndex::isValid($index)) {
                $context->buildViolation(BackpackIndex::message())->atPath($field)->addViolation();
            }
        }
    }

    public function from(): int
    {
        return \is_int($this->from) ? $this->from : throw new \LogicException('Input must be validated before use.');
    }

    public function to(): int
    {
        return \is_int($this->to) ? $this->to : throw new \LogicException('Input must be validated before use.');
    }
}
