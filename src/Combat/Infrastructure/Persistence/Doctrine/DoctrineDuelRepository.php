<?php

declare(strict_types=1);

namespace App\Combat\Infrastructure\Persistence\Doctrine;

use App\Combat\Domain\Model\Duel;
use App\Combat\Domain\Model\DuelId;
use App\Combat\Domain\Repository\DuelRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

final readonly class DoctrineDuelRepository implements DuelRepository
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function nextIdentity(): DuelId
    {
        return DuelId::fromString(Uuid::v7()->toRfc4122());
    }

    public function save(Duel $duel): void
    {
        $this->entityManager->persist($duel);
        $this->entityManager->flush();
    }
}
