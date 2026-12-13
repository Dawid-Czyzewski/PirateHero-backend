<?php

declare(strict_types=1);

namespace App\Quest\Infrastructure\Persistence\Doctrine\Type;

use App\Quest\Domain\Model\QuestBoardId;
use App\Shared\Infrastructure\Persistence\Doctrine\Type\UuidType;

final class QuestBoardIdType extends UuidType
{
    public const NAME = 'quest_board_id';

    protected function idClass(): string
    {
        return QuestBoardId::class;
    }
}
