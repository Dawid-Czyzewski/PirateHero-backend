<?php

declare(strict_types=1);

namespace App\Quest\Presentation\Api\Error;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;

#[AsEventListener(event: KernelEvents::EXCEPTION, priority: 16)]
final class QuestProblemListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        $problem = $event->getThrowable();
        if (!$problem instanceof QuestProblem) {
            return;
        }

        $status = $problem->getStatusCode();
        $event->setResponse(new JsonResponse(
            [
                'type' => \sprintf('/errors/%d', $status),
                'title' => Response::$statusTexts[$status] ?? 'An error occurred',
                'status' => $status,
                'detail' => $problem->getMessage(),
                'code' => $problem->errorCode,
            ],
            $status,
            ['Content-Type' => 'application/problem+json'],
        ));
    }
}
