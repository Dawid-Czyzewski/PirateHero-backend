<?php

declare(strict_types=1);

namespace App\Combat\Infrastructure\Persistence\Doctrine;

use App\Combat\Domain\Model\CombatantId;
use App\Combat\Domain\Model\Duel;
use App\Combat\Domain\Model\DuelId;
use App\Combat\Domain\Repository\DuelRepository;
use App\Combat\Infrastructure\Persistence\Doctrine\Type\CombatantIdType;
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

    public function latestBetween(CombatantId $attackerId, CombatantId $defenderId): ?Duel
    {
        $duel = $this->entityManager->createQueryBuilder()
            ->select('d')
            ->from(Duel::class, 'd')
            ->where('d.attackerId = :attacker')
            ->andWhere('d.defenderId = :defender')
            ->orderBy('d.foughtAt', 'DESC')
            ->setMaxResults(1)
            ->setParameter('attacker', $attackerId, CombatantIdType::NAME)
            ->setParameter('defender', $defenderId, CombatantIdType::NAME)
            ->getQuery()
            ->getOneOrNullResult();

        return $duel instanceof Duel ? $duel : null;
    }
}
