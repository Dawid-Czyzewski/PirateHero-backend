<?php

declare(strict_types=1);

namespace App\Quest\Presentation\Api\Error;

use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Domain\Exception\InsufficientGoldTeeth;
use App\Character\Presentation\Api\State\ItemHttpErrors;
use App\Quest\Domain\Exception\NoActiveQuest;
use App\Quest\Domain\Exception\QuestAlreadyActive;
use App\Quest\Domain\Exception\QuestOfferNotFound;
use App\Quest\Domain\Exception\QuestStillInProgress;

final class QuestHttpErrors
{
    public const QUEST_ACTIVE = 'Masz już zlecenie w toku.';
    public const QUEST_IN_PROGRESS = 'Zlecenie jeszcze trwa: zostało %d s.';
    public const NO_ACTIVE_QUEST = 'Nie masz zlecenia do odebrania.';
    public const OFFER_NOT_FOUND = 'Tego zlecenia nie ma na tablicy.';

    public const CODE_CHARACTER_NOT_FOUND = 'character_not_found';
    public const CODE_QUEST_ACTIVE = 'quest_active';
    public const CODE_QUEST_IN_PROGRESS = 'quest_in_progress';
    public const CODE_NO_ACTIVE_QUEST = 'quest_not_active';
    public const CODE_OFFER_NOT_FOUND = 'quest_offer_not_found';
    public const CODE_NOT_ENOUGH_GOLD_TEETH = 'not_enough_gold_teeth';

    private function __construct()
    {
    }

    public static function of(CharacterNotFound|QuestAlreadyActive|QuestStillInProgress|NoActiveQuest|QuestOfferNotFound|InsufficientGoldTeeth $error): QuestProblem
    {
        return match (true) {
            $error instanceof CharacterNotFound => new QuestProblem(404, self::CODE_CHARACTER_NOT_FOUND, ItemHttpErrors::CREATE_CHARACTER_FIRST),
            $error instanceof QuestAlreadyActive => new QuestProblem(409, self::CODE_QUEST_ACTIVE, self::QUEST_ACTIVE),
            $error instanceof QuestStillInProgress => new QuestProblem(409, self::CODE_QUEST_IN_PROGRESS, \sprintf(self::QUEST_IN_PROGRESS, $error->remainingSeconds)),
            $error instanceof NoActiveQuest => new QuestProblem(409, self::CODE_NO_ACTIVE_QUEST, self::NO_ACTIVE_QUEST),
            $error instanceof QuestOfferNotFound => new QuestProblem(404, self::CODE_OFFER_NOT_FOUND, self::OFFER_NOT_FOUND),
            $error instanceof InsufficientGoldTeeth => new QuestProblem(409, self::CODE_NOT_ENOUGH_GOLD_TEETH, \sprintf(ItemHttpErrors::NOT_ENOUGH_GOLD_TEETH, $error->price, $error->available)),
        };
    }
}
