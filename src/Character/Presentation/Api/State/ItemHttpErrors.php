<?php

declare(strict_types=1);

namespace App\Character\Presentation\Api\State;

use App\Character\Domain\Exception\BackpackFull;
use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Domain\Exception\InsufficientOnions;
use App\Character\Domain\Exception\ItemNotFound;
use App\Character\Domain\Exception\ItemNotInBackpack;
use App\Character\Domain\Exception\LevelTooLow;
use App\Character\Domain\Exception\SlotEmpty;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class ItemHttpErrors
{
    private function __construct()
    {
    }

    public static function of(CharacterNotFound|ItemNotFound|ItemNotInBackpack|InsufficientOnions|BackpackFull|LevelTooLow|SlotEmpty $error): HttpException
    {
        return match (true) {
            $error instanceof CharacterNotFound => new NotFoundHttpException('Character not found.'),
            $error instanceof ItemNotFound => new NotFoundHttpException('Nie ma takiego przedmiotu.'),
            $error instanceof ItemNotInBackpack => new NotFoundHttpException('Nie masz tego przedmiotu w plecaku.'),
            $error instanceof InsufficientOnions => new ConflictHttpException(\sprintf('Za mało Cebulionów: potrzeba %d, masz %d.', $error->price, $error->available)),
            $error instanceof BackpackFull => new ConflictHttpException(\sprintf('Plecak jest pełny (%d przedmiotów).', $error->capacity)),
            $error instanceof LevelTooLow => new ConflictHttpException(\sprintf('Ten przedmiot wymaga poziomu %d.', $error->required)),
            $error instanceof SlotEmpty => new ConflictHttpException('W tym slocie nic nie masz.'),
        };
    }
}
