<?php

declare(strict_types=1);

namespace App\Combat\Infrastructure\Persistence\Doctrine\Type;

use App\Combat\Domain\Model\CombatantId;
use App\Shared\Infrastructure\Persistence\Doctrine\Type\UuidType;

final class CombatantIdType extends UuidType
{
    public const NAME = 'combatant_id';

    protected function idClass(): string
    {
        return CombatantId::class;
    }
}
