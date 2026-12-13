<?php

declare(strict_types=1);

namespace App\Quest\Domain\Model;

final class QuestCatalog
{
    private const TEMPLATES = [
        ['promotion-flyers', QuestCategory::Promotion, QuestLength::Short, 'Rozdawanie ulotek pod Halą Cebulową'],
        ['promotion-megaphone', QuestCategory::Promotion, QuestLength::Medium, 'Wykrzykiwanie zapowiedzi gali przez megafon'],
        ['promotion-posters', QuestCategory::Promotion, QuestLength::Medium, 'Wklejanie plakatów z własną gębą na całym osiedlu'],
        ['promotion-bus-tour', QuestCategory::Promotion, QuestLength::Long, 'Objazd dzielnic busem z wielką cebulą na dachu'],
        ['security-locker-room', QuestCategory::Security, QuestLength::Short, 'Pilnowanie szatni przed wścibskimi fanami'],
        ['security-troublemaker', QuestCategory::Security, QuestLength::Short, 'Wyprowadzenie awanturnika z trybun'],
        ['security-press-conference', QuestCategory::Security, QuestLength::Medium, 'Ochrona konferencji, na której latają krzesła'],
        ['security-belt-watch', QuestCategory::Security, QuestLength::Long, 'Nocna warta przy pasie mistrza Kiszonej Ligi'],
        ['training-push-ups', QuestCategory::Training, QuestLength::Short, 'Sto pompek na rozgrzewkę przed śniadaniem'],
        ['training-sparring', QuestCategory::Training, QuestLength::Medium, 'Sparing z zapaśnikiem z osiedlowej siłowni'],
        ['training-heavy-bag', QuestCategory::Training, QuestLength::Long, 'Tłuczenie worka aż do zmroku'],
        ['training-camp', QuestCategory::Training, QuestLength::Long, 'Obóz kondycyjny u trenera Ogórka'],
        ['media-octagon-interview', QuestCategory::Media, QuestLength::Short, 'Szybki wywiad pod klatką dla Cebula TV'],
        ['media-callout-video', QuestCategory::Media, QuestLength::Medium, 'Nagranie filmiku z wyzwaniem dla rywala'],
        ['media-podcast', QuestCategory::Media, QuestLength::Medium, 'Gościnny występ w podcaście Gong i Gadka'],
        ['media-kebab-commercial', QuestCategory::Media, QuestLength::Long, 'Całodniowe zdjęcia do reklamy budki Kebab pod Gongiem'],
    ];

    private function __construct()
    {
    }

    /**
     * @return list<QuestTemplate>
     */
    public static function all(): array
    {
        return array_map(
            static fn (array $template): QuestTemplate => new QuestTemplate($template[0], $template[1], $template[2], $template[3]),
            self::TEMPLATES,
        );
    }

    /**
     * @return list<QuestTemplate>
     */
    public static function ofLength(QuestLength $length): array
    {
        return array_values(array_filter(self::all(), static fn (QuestTemplate $template): bool => $template->length === $length));
    }
}
