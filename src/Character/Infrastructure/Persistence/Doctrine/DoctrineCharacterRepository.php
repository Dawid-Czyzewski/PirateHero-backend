<?php

declare(strict_types=1);

namespace App\Character\Infrastructure\Persistence\Doctrine;

use App\Character\Domain\Exception\CharacterAlreadyExists;
use App\Character\Domain\Model\Character;
use App\Character\Domain\Model\CharacterId;
use App\Character\Domain\Repository\CharacterRepository;
use App\Shared\Domain\Model\UserId;
use App\Shared\Infrastructure\Persistence\Doctrine\Type\UserIdType;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Symfony\Component\Uid\Uuid;

final readonly class DoctrineCharacterRepository implements CharacterRepository
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function nextIdentity(): CharacterId
    {
        return CharacterId::fromString(Uuid::v7()->toRfc4122());
    }

    public function save(Character $character): void
    {
        $this->entityManager->persist($character);

        try {
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            throw CharacterAlreadyExists::forUser($character->userId());
        }
    }

    public function ofId(CharacterId $id): ?Character
    {
        return $this->repository()->find($id);
    }

    public function ofUserId(UserId $userId): ?Character
    {
        return $this->repository()->findOneBy(['userId' => $userId]);
    }

    public function rivalsOf(UserId $excluded, int $level, int $medals, int $limit): array
    {
        $rivals = $this->entityManager->createQueryBuilder()
            ->select('c', 'ABS(c.level.value - :level) AS HIDDEN levelGap', 'ABS(c.wallet.medals - :medals) AS HIDDEN medalsGap')
            ->from(Character::class, 'c')
            ->where('c.userId <> :excluded')
            ->orderBy('levelGap', 'ASC')
            ->addOrderBy('medalsGap', 'ASC')
            ->setMaxResults($limit)
            ->setParameter('excluded', $excluded, UserIdType::NAME)
            ->setParameter('level', $level)
            ->setParameter('medals', $medals)
            ->getQuery()
            ->getResult();

        return $rivals;
    }

    /**
     * @return EntityRepository<Character>
     */
    private function repository(): EntityRepository
    {
        return $this->entityManager->getRepository(Character::class);
    }
}
