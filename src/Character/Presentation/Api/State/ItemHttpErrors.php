<?php

declare(strict_types=1);

namespace App\Character\Presentation\Api\State;

use App\Character\Domain\Exception\BackpackFull;
use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Domain\Exception\InsufficientGoldTeeth;
use App\Character\Domain\Exception\InsufficientOnions;
use App\Character\Domain\Exception\ItemNotFound;
use App\Character\Domain\Exception\ItemNotInBackpack;
use App\Character\Domain\Exception\SlotEmpty;
use App\Character\Domain\Exception\SlotMismatch;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class ItemHttpErrors
{
    private function __construct()
    {
    }

    public static function of(CharacterNotFound|ItemNotFound|ItemNotInBackpack|InsufficientOnions|InsufficientGoldTeeth|BackpackFull|SlotEmpty|SlotMismatch $error): HttpException
    {
        return match (true) {
            $error instanceof CharacterNotFound => new NotFoundHttpException('Character not found.'),
            $error instanceof ItemNotFound => new NotFoundHttpException('Tego przedmiotu nie ma w ofercie sklepu.'),
            $error instanceof ItemNotInBackpack => new NotFoundHttpException('Nie masz tego przedmiotu w plecaku.'),
            $error instanceof InsufficientOnions => new ConflictHttpException(\sprintf('Za mało Cebulionów: potrzeba %d, masz %d.', $error->price, $error->available)),
            $error instanceof BackpackFull => new ConflictHttpException(\sprintf('Plecak jest pełny (%d przedmiotów).', $error->capacity)),
            $error instanceof InsufficientGoldTeeth => new ConflictHttpException(\sprintf('Za mało Złotych Zębów: potrzeba %d, masz %d.', $error->price, $error->available)),
            $error instanceof SlotEmpty => new ConflictHttpException('W tym slocie nic nie masz.'),
            $error instanceof SlotMismatch => new UnprocessableEntityHttpException('Ten przedmiot nie pasuje do tego slotu.'),
        };
    }
}
