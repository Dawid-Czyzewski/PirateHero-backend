<?php

declare(strict_types=1);

namespace App\Quest\Infrastructure\Persistence\Doctrine\Type;

use App\Quest\Domain\Model\ActiveQuest;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\JsonType;

/**
 * @phpstan-import-type ActiveQuestData from ActiveQuest
 */
final class ActiveQuestType extends JsonType
{
    public const NAME = 'active_quest';

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        if (null === $value) {
            return null;
        }
        if (!$value instanceof ActiveQuest) {
            throw InvalidType::new($value, self::class, [ActiveQuest::class, 'null']);
        }

        return (string) parent::convertToDatabaseValue($value->toArray(), $platform);
    }

    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?ActiveQuest
    {
        /** @var ActiveQuestData|null $active */
        $active = parent::convertToPHPValue($value, $platform);

        return null === $active ? null : ActiveQuest::fromArray($active);
    }
}
