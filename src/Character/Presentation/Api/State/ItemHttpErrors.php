<?php

declare(strict_types=1);

namespace App\Character\Presentation\Api\State;

use App\Character\Domain\Exception\BackpackFull;
use App\Character\Domain\Exception\BackpackPlaceOccupied;
use App\Character\Domain\Exception\BackpackPlaceOutOfRange;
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
    public const NOT_ON_OFFER = 'Tego przedmiotu nie ma w ofercie sklepu.';
    public const EMPTY_BACKPACK_PLACE = 'W tym miejscu plecaka nic nie ma.';
    public const NOT_ENOUGH_ONIONS = 'Za mało Cebulionów: potrzeba %d, masz %d.';
    public const BACKPACK_FULL = 'Plecak jest pełny (%d przedmiotów).';
    public const BACKPACK_PLACE_TAKEN = 'To miejsce w plecaku jest zajęte.';
    public const BACKPACK_PLACE_OUT_OF_RANGE = 'Miejsce w plecaku to liczba od 0 do %d.';
    public const NOT_ENOUGH_GOLD_TEETH = 'Za mało Złotych Zębów: potrzeba %d, masz %d.';
    public const EMPTY_SLOT = 'W tym slocie nic nie masz.';
    public const SLOT_MISMATCH = 'Ten przedmiot nie pasuje do tego slotu.';
    public const CREATE_CHARACTER_FIRST = 'Najpierw stwórz postać.';

    private function __construct()
    {
    }

    public static function of(CharacterNotFound|ItemNotFound|ItemNotInBackpack|InsufficientOnions|InsufficientGoldTeeth|BackpackFull|BackpackPlaceOccupied|BackpackPlaceOutOfRange|SlotEmpty|SlotMismatch $error): HttpException
    {
        return match (true) {
            $error instanceof CharacterNotFound => new NotFoundHttpException('Character not found.'),
            $error instanceof ItemNotFound => new NotFoundHttpException(self::NOT_ON_OFFER),
            $error instanceof ItemNotInBackpack => new NotFoundHttpException(self::EMPTY_BACKPACK_PLACE),
            $error instanceof InsufficientOnions => new ConflictHttpException(\sprintf(self::NOT_ENOUGH_ONIONS, $error->price, $error->available)),
            $error instanceof BackpackFull => new ConflictHttpException(\sprintf(self::BACKPACK_FULL, $error->capacity)),
            $error instanceof BackpackPlaceOccupied => new ConflictHttpException(self::BACKPACK_PLACE_TAKEN),
            $error instanceof BackpackPlaceOutOfRange => new UnprocessableEntityHttpException(\sprintf(self::BACKPACK_PLACE_OUT_OF_RANGE, $error->capacity - 1)),
            $error instanceof InsufficientGoldTeeth => new ConflictHttpException(\sprintf(self::NOT_ENOUGH_GOLD_TEETH, $error->price, $error->available)),
            $error instanceof SlotEmpty => new ConflictHttpException(self::EMPTY_SLOT),
            $error instanceof SlotMismatch => new UnprocessableEntityHttpException(self::SLOT_MISMATCH),
        };
    }
}
