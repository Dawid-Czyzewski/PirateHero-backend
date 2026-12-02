<?php

declare(strict_types=1);

namespace App\Character\Infrastructure\Persistence\Doctrine\Type;

use App\Character\Domain\Model\Equipment;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\JsonType;

final class EquipmentType extends JsonType
{
    public const NAME = 'equipment';

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): string
    {
        if (!$value instanceof Equipment) {
            throw InvalidType::new($value, self::class, [Equipment::class]);
        }

        return (string) parent::convertToDatabaseValue($value->toArray(), $platform);
    }

    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): Equipment
    {
        /** @var array<string, array{id: string, slot: string, tier: int, level: int}|null>|null $items */
        $items = parent::convertToPHPValue($value, $platform);

        return Equipment::fromArray($items ?? []);
    }
}
