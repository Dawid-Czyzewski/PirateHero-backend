<?php

declare(strict_types=1);

namespace App\Quest\Domain\Model;

final class QuestCatalog
{
    private const TEMPLATES = [
        ['promotion-flyers', QuestCategory::Promotion, QuestLength::Short, 'Rozdawanie ulotek pod Halą Cebulową', 'Hala świeci pustkami, a promotor liczy krzesła. Rozdaj stos ulotek, zanim porwie je wiatr.'],
        ['promotion-megaphone', QuestCategory::Promotion, QuestLength::Medium, 'Wykrzykiwanie zapowiedzi gali przez megafon', 'Spiker stracił głos na wczorajszym karaoke. Łap megafon i wykrzycz zapowiedź gali na cały rynek.'],
        ['promotion-posters', QuestCategory::Promotion, QuestLength::Medium, 'Wklejanie plakatów z własną gębą na całym osiedlu', 'Wiadro kleju, sto plakatów i Twoja mina numer trzy. Osiedle ma Cię zapamiętać.'],
        ['promotion-bus-tour', QuestCategory::Promotion, QuestLength::Long, 'Objazd dzielnic busem z wielką cebulą na dachu', 'Bus ledwo jedzie, cebula na dachu się kiwa, a dzielnice czekają na pozdrowienia od zawodnika.'],
        ['security-locker-room', QuestCategory::Security, QuestLength::Short, 'Pilnowanie szatni przed wścibskimi fanami', 'Fani chcą zdjęcia z ręcznikiem mistrza. Stań w drzwiach i nie daj się przekupić paluszkami.'],
        ['security-troublemaker', QuestCategory::Security, QuestLength::Short, 'Wyprowadzenie awanturnika z trybun', 'Pan z trzeciego rzędu rzuca w sędziego ogórkami. Odprowadź go grzecznie, ale stanowczo.'],
        ['security-press-conference', QuestCategory::Security, QuestLength::Medium, 'Ochrona konferencji, na której latają krzesła', 'Zawodnicy mieli tylko porozmawiać, a w powietrzu jest już drugie krzesło. Pilnuj mikrofonów.'],
        ['security-belt-watch', QuestCategory::Security, QuestLength::Long, 'Nocna warta przy pasie mistrza Kiszonej Ligi', 'Ktoś chce podmienić pas mistrza na pas od szlafroka. Siedź przy gablocie do rana i nie zaśnij.'],
        ['training-push-ups', QuestCategory::Training, QuestLength::Short, 'Sto pompek na rozgrzewkę przed śniadaniem', 'Trener twierdzi, że śniadanie trzeba sobie wypompować. Licz głośno, bo on i tak oszukuje.'],
        ['training-sparring', QuestCategory::Training, QuestLength::Medium, 'Sparing z zapaśnikiem z osiedlowej siłowni', 'Miejscowy zapaśnik szuka kogoś, kto nie ucieknie po pierwszym uścisku. Padło na Ciebie.'],
        ['training-heavy-bag', QuestCategory::Training, QuestLength::Long, 'Tłuczenie worka aż do zmroku', 'Worek wisi od lat i jeszcze nikt go nie zerwał. Bij, aż zgaśnie ostatnia latarnia.'],
        ['training-camp', QuestCategory::Training, QuestLength::Long, 'Obóz kondycyjny u trenera Ogórka', 'Pobudka o świcie, bieg pod górę i zupa z kiszonych ogórków. Trener Ogórek nie zna litości.'],
        ['media-octagon-interview', QuestCategory::Media, QuestLength::Short, 'Szybki wywiad pod klatką dla Cebula TV', 'Reporterka ma jedno pytanie i pół minuty do reklam. Powiedz coś, co wejdzie do wiadomości.'],
        ['media-callout-video', QuestCategory::Media, QuestLength::Medium, 'Nagranie filmiku z wyzwaniem dla rywala', 'Rywal od tygodnia opowiada bzdury. Ustaw telefon, zrób groźną minę i wyzwij go jak należy.'],
        ['media-podcast', QuestCategory::Media, QuestLength::Medium, 'Gościnny występ w podcaście Gong i Gadka', 'Prowadzący obiecali luźną rozmowę, a potem wyciągnęli listę Twoich porażek. Zachowaj zimną krew.'],
        ['media-kebab-commercial', QuestCategory::Media, QuestLength::Long, 'Całodniowe zdjęcia do reklamy budki Kebab pod Gongiem', 'Reżyser chce czterdziestu dubli z gryzieniem bułki. Uśmiechaj się, nawet gdy sos kapie na spodenki.'],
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
            static fn (array $template): QuestTemplate => new QuestTemplate($template[0], $template[1], $template[2], $template[3], $template[4]),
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

    /**
     * @param list<string> $usedKeys
     *
     * @return list<QuestTemplate>
     */
    public static function ofLengthWithout(QuestLength $length, array $usedKeys): array
    {
        return array_values(array_filter(self::ofLength($length), static fn (QuestTemplate $template): bool => !\in_array($template->key, $usedKeys, true)));
    }
}
