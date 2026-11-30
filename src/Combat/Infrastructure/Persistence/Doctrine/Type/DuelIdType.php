<?php

declare(strict_types=1);

namespace App\Combat\Infrastructure\Persistence\Doctrine\Type;

use App\Combat\Domain\Model\DuelId;
use App\Shared\Infrastructure\Persistence\Doctrine\Type\UuidType;

final class DuelIdType extends UuidType
{
    public const NAME = 'duel_id';

    protected function idClass(): string
    {
        return DuelId::class;
    }
}
