<?php

declare(strict_types=1);

namespace App\Combat\Presentation\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Character\Domain\Exception\CharacterNotFound;
use App\Character\Domain\Exception\InsufficientFightPoints;
use App\Combat\Application\Command\Duel\DuelHandler;
use App\Combat\Domain\Exception\OpponentNotFound;
use App\Combat\Domain\Exception\RematchTooSoon;
use App\Combat\Domain\Exception\SelfDuel;
use App\Combat\Presentation\Api\DuelInput;
use App\Combat\Presentation\Api\DuelResource;
use App\Shared\Application\Security\CurrentUser;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * @implements ProcessorInterface<DuelInput, DuelResource>
 */
final readonly class DuelProcessor implements ProcessorInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private DuelHandler $duel,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): DuelResource
    {
        $userId = ($this->currentUser->userId() ?? throw new AccessDeniedException())->toString();

        try {
            return DuelResource::fromView(($this->duel)($data->toCommand($userId)));
        } catch (CharacterNotFound) {
            throw new NotFoundHttpException('Character not found.');
        } catch (OpponentNotFound) {
            throw new NotFoundHttpException('Opponent not found.');
        } catch (SelfDuel) {
            throw new UnprocessableEntityHttpException('Nie możesz walczyć sam ze sobą.');
        } catch (InsufficientFightPoints $e) {
            throw new ConflictHttpException(\sprintf('Za mało punktów walki: potrzeba %d, masz %d.', $e->cost, $e->available));
        } catch (RematchTooSoon $e) {
            throw new ConflictHttpException(\sprintf('Z tym rywalem walczyłeś niedawno. Spróbuj za %d min.', $e->minutesLeft));
        }
    }
}
