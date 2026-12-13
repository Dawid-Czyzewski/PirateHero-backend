<?php

declare(strict_types=1);

namespace App\Quest\Infrastructure\Persistence\Doctrine\Type;

use App\Quest\Domain\Model\QuestOffers;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\JsonType;

final class QuestOffersType extends JsonType
{
    public const NAME = 'quest_offers';

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): string
    {
        if (!$value instanceof QuestOffers) {
            throw InvalidType::new($value, self::class, [QuestOffers::class]);
        }

        return (string) parent::convertToDatabaseValue($value->toArray(), $platform);
    }

    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): QuestOffers
    {
        /** @var array{serial: int, level: int, offers: list<array{id: string, templateKey: string, category: string, length: string, title: string, reward: array{experience: int, onions: int}}>}|null $offers */
        $offers = parent::convertToPHPValue($value, $platform);

        return null === $offers ? QuestOffers::none() : QuestOffers::fromArray($offers);
    }
}
