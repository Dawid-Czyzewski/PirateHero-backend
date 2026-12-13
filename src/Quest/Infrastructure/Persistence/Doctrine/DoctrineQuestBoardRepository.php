<?php

declare(strict_types=1);

namespace App\Quest\Infrastructure\Persistence\Doctrine;

use App\Quest\Domain\Model\QuestBoard;
use App\Quest\Domain\Model\QuestBoardId;
use App\Quest\Domain\Repository\QuestBoardRepository;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineQuestBoardRepository implements QuestBoardRepository
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function ofId(QuestBoardId $id): ?QuestBoard
    {
        return $this->entityManager->find(QuestBoard::class, $id);
    }

    public function save(QuestBoard $board): void
    {
        $this->entityManager->persist($board);
        $this->entityManager->flush();
    }
}
