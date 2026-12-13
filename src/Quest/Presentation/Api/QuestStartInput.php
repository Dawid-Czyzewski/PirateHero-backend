<?php

declare(strict_types=1);

namespace App\Quest\Presentation\Api;

use App\Quest\Application\Command\StartQuest\StartQuestCommand;
use Symfony\Component\Validator\Constraints as Assert;

final class QuestStartInput
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 32)]
    public ?string $offerId = null;

    public function toCommand(string $userId): StartQuestCommand
    {
        return new StartQuestCommand($userId, $this->offerId ?? throw new \LogicException('Input must be validated before use.'));
    }
}
