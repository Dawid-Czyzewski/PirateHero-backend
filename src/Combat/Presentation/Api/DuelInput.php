<?php

declare(strict_types=1);

namespace App\Combat\Presentation\Api;

use App\Combat\Application\Command\Duel\DuelCommand;
use Symfony\Component\Validator\Constraints as Assert;

final class DuelInput
{
    #[Assert\NotBlank]
    #[Assert\Uuid]
    public ?string $opponentId = null;

    public function toCommand(string $userId): DuelCommand
    {
        return new DuelCommand($userId, $this->opponentId ?? throw new \LogicException('Input must be validated before use.'));
    }
}
