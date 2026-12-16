<?php

declare(strict_types=1);

namespace App\Quest\Presentation\Api\Error;

use App\Character\Domain\Exception\BackpackFull;
use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Domain\Exception\InsufficientGoldTeeth;
use App\Character\Domain\Exception\InsufficientQuestEnergy;
use App\Character\Presentation\Api\State\ItemHttpErrors;
use App\Quest\Domain\Exception\NoActiveQuest;
use App\Quest\Domain\Exception\QuestAlreadyActive;
use App\Quest\Domain\Exception\QuestAlreadyFinished;
use App\Quest\Domain\Exception\QuestOfferNotFound;
use App\Quest\Domain\Exception\QuestStillInProgress;

final class QuestHttpErrors
{
    public const QUEST_ACTIVE = 'Masz już misję w toku.';
    public const QUEST_IN_PROGRESS = 'Misja jeszcze trwa: zostało %d s.';
    public const NO_ACTIVE_QUEST = 'Nie masz aktywnej misji.';
    public const OFFER_NOT_FOUND = 'Tej misji nie ma na tablicy.';
    public const QUEST_FINISHED = 'Misja jest już zakończona, odbierz nagrodę.';
    public const NOT_ENOUGH_QUEST_ENERGY = 'Za mało energii misji: potrzeba %d, masz %d.';

    public const CODE_CHARACTER_NOT_FOUND = 'character_not_found';
    public const CODE_QUEST_ACTIVE = 'quest_active';
    public const CODE_QUEST_IN_PROGRESS = 'quest_in_progress';
    public const CODE_NO_ACTIVE_QUEST = 'quest_not_active';
    public const CODE_OFFER_NOT_FOUND = 'quest_offer_not_found';
    public const CODE_NOT_ENOUGH_GOLD_TEETH = 'not_enough_gold_teeth';
    public const CODE_NOT_ENOUGH_QUEST_ENERGY = 'not_enough_quest_energy';
    public const CODE_QUEST_FINISHED = 'quest_already_finished';
    public const CODE_BACKPACK_FULL = 'backpack_full';

    private function __construct()
    {
    }

    public static function of(CharacterNotFound|QuestAlreadyActive|QuestStillInProgress|NoActiveQuest|QuestOfferNotFound|InsufficientGoldTeeth|InsufficientQuestEnergy|QuestAlreadyFinished|BackpackFull $error): QuestProblem
    {
        return match (true) {
            $error instanceof CharacterNotFound => new QuestProblem(404, self::CODE_CHARACTER_NOT_FOUND, ItemHttpErrors::CREATE_CHARACTER_FIRST),
            $error instanceof QuestAlreadyActive => new QuestProblem(409, self::CODE_QUEST_ACTIVE, self::QUEST_ACTIVE),
            $error instanceof QuestStillInProgress => new QuestProblem(409, self::CODE_QUEST_IN_PROGRESS, \sprintf(self::QUEST_IN_PROGRESS, $error->remainingSeconds)),
            $error instanceof NoActiveQuest => new QuestProblem(409, self::CODE_NO_ACTIVE_QUEST, self::NO_ACTIVE_QUEST),
            $error instanceof QuestOfferNotFound => new QuestProblem(404, self::CODE_OFFER_NOT_FOUND, self::OFFER_NOT_FOUND),
            $error instanceof QuestAlreadyFinished => new QuestProblem(409, self::CODE_QUEST_FINISHED, self::QUEST_FINISHED),
            $error instanceof BackpackFull => new QuestProblem(409, self::CODE_BACKPACK_FULL, \sprintf(ItemHttpErrors::BACKPACK_FULL, $error->capacity)),
            $error instanceof InsufficientQuestEnergy => new QuestProblem(409, self::CODE_NOT_ENOUGH_QUEST_ENERGY, \sprintf(self::NOT_ENOUGH_QUEST_ENERGY, $error->cost, $error->available)),
            $error instanceof InsufficientGoldTeeth => new QuestProblem(409, self::CODE_NOT_ENOUGH_GOLD_TEETH, \sprintf(ItemHttpErrors::NOT_ENOUGH_GOLD_TEETH, $error->price, $error->available)),
        };
    }
}
