<?php

declare(strict_types=1);

namespace App\Quest\Presentation\Api\Error;

use Symfony\Component\HttpKernel\Exception\HttpException;

final class QuestProblem extends HttpException
{
    public function __construct(int $statusCode, public readonly string $errorCode, string $message)
    {
        parent::__construct($statusCode, $message);
    }
}
