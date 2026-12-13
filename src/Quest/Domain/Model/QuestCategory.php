<?php

declare(strict_types=1);

namespace App\Quest\Domain\Model;

enum QuestCategory: string
{
    case Promotion = 'promotion';
    case Security = 'security';
    case Training = 'training';
    case Media = 'media';
}
