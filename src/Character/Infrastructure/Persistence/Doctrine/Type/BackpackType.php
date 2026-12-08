<?php

declare(strict_types=1);

namespace App\Character\Infrastructure\Persistence\Doctrine\Type;

use App\Character\Domain\Model\Backpack;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\JsonType;

final class BackpackType extends JsonType
{
    public const NAME = 'backpack';

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): string
    {
        if (!$value instanceof Backpack) {
            throw InvalidType::new($value, self::class, [Backpack::class]);
        }

        return (string) parent::convertToDatabaseValue($value->toArray(), $platform);
    }

    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): Backpack
    {
        /** @var list<array{id: string, slot: string, tier: int, level: int}|null>|null $places */
        $places = parent::convertToPHPValue($value, $platform);

        return Backpack::fromArray($places ?? []);
    }
}
