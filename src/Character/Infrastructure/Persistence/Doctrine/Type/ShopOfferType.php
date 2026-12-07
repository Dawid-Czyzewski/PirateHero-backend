<?php

declare(strict_types=1);

namespace App\Character\Infrastructure\Persistence\Doctrine\Type;

use App\Character\Domain\Model\ShopOffer;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\JsonType;

final class ShopOfferType extends JsonType
{
    public const NAME = 'shop_offer';

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): string
    {
        if (!$value instanceof ShopOffer) {
            throw InvalidType::new($value, self::class, [ShopOffer::class]);
        }

        return (string) parent::convertToDatabaseValue($value->toArray(), $platform);
    }

    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ShopOffer
    {
        /** @var array{serial: int, level: int, lastFreeRerollAt?: string|null, tiles: list<array{id: string, slot: string, tier: int, level: int}|null>}|null $offer */
        $offer = parent::convertToPHPValue($value, $platform);

        return null === $offer ? ShopOffer::none() : ShopOffer::fromArray($offer);
    }
}
