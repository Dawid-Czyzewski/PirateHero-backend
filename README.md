# Freak Legends API

REST API gry przeglądarkowej **FREAK LEGENDS**. Frontend (Next.js) jest w osobnym repo i łączy się z API z `http://localhost:3000`.

Stack: Symfony 7.4 LTS, API Platform 4, Doctrine ORM + Migrations, PostgreSQL 18, JWT (LexikJWTAuthenticationBundle) + refresh tokeny (GesdinetJWTRefreshTokenBundle), NelmioCorsBundle, Symfony Rate Limiter.

Architektura: **DDD + porty i adaptery** (opis niżej, w sekcji [Architektura](#architektura)).

## Wymagania

- **PHP 8.5.12+** (NTS x64) z rozszerzeniami `pdo_pgsql`, `pgsql`, `intl`, `sodium`, `openssl`, `mbstring`, `curl`, `fileinfo`, `zip` i OPcache (w PHP 8.5 jest wbudowany). `composer.json` wymaga `php >=8.5` i ustawia `config.platform.php` na `8.5.12`.
- Composer 2
- PostgreSQL 18 (usługa Windows na `127.0.0.1:5432`)
- [Symfony CLI](https://symfony.com/download) 5.x. Plik `.php-version` (`8.5`) wybiera właściwe PHP, gdy w systemie jest kilka wersji.

### Instalacja PHP 8.5 na Windows (obok XAMPP)

1. Pobierz `php-8.5.12-1-nts-Win32-vs17-x64.zip` (VS17 x64 Non Thread Safe) ze strony <https://www.php.net/downloads.php?os=windows> i porównaj SHA256 z sumą podaną na tej stronie (`Get-FileHash .\php-8.5.12-1-nts-Win32-vs17-x64.zip -Algorithm SHA256`).
2. Rozpakuj do `C:\php\8.5`, skopiuj `php.ini-development` jako `php.ini` i ustaw w nim:

   ```ini
   memory_limit = 512M
   extension_dir = "ext"
   extension=curl
   extension=fileinfo
   extension=intl
   extension=mbstring
   extension=openssl
   extension=pdo_pgsql
   extension=pgsql
   extension=sodium
   extension=zip
   date.timezone = Europe/Warsaw
   opcache.enable=1
   curl.cainfo = "C:/php/8.5/extras/ssl/cacert.pem"
   openssl.cafile = "C:/php/8.5/extras/ssl/cacert.pem"
   ```

   `cacert.pem` pobierz z <https://curl.se/ca/cacert.pem> (suma w `cacert.pem.sha256`) do `C:\php\8.5\extras\ssl\`.

3. Dodaj `C:\php\8.5` do PATH użytkownika **przed** `D:\xamp\php` (PowerShell, potem otwórz nowy terminal):

   ```powershell
   $p = [Environment]::GetEnvironmentVariable('Path','User') -split ';' | Where-Object { $_ -and $_ -ne 'C:\php\8.5' }
   $i = [Array]::IndexOf($p, 'D:\xamp\php')
   [Environment]::SetEnvironmentVariable('Path', ((@($p[0..($i-1)]) + 'C:\php\8.5' + @($p[$i..($p.Count-1)])) -join ';'), 'User')
   ```

   Albo: Ustawienia → System → Informacje → Zaawansowane ustawienia systemu → Zmienne środowiskowe → `Path` użytkownika → Nowy `C:\php\8.5` → Przenieś w górę nad `D:\xamp\php`.

### Sprawdzenie środowiska (FL0)

```bash
php -v                     # PHP 8.5.12 (cli) ... (NTS Visual C++ 2022 x64)
where php                  # pierwsza linia: C:\php\8.5\php.exe
php -m                     # m.in. curl, fileinfo, intl, mbstring, openssl, pdo_pgsql, pgsql, sodium, zip, Zend OPcache
composer -V                # Composer 2.x, "PHP version 8.5.12 (C:\php\8.5\php.exe)"
symfony -V                 # Symfony CLI 5.x
symfony local:php:list     # 8.5.12 z C:\php\8.5 oznaczone jako System
psql --version             # psql (PostgreSQL) 18.x
php bin/console doctrine:migrations:status
php bin/console lint:container
```

Usługa PostgreSQL (PowerShell): `Get-Service *postgres*` (Running) i `Test-NetConnection 127.0.0.1 -Port 5432` (`TcpTestSucceeded : True`).

## Instalacja krok po kroku

```bash
cd D:\portfolio\FameGame\freak-legends-api
composer install
```

1. Utwórz `.env.local` (jest w `.gitignore`, nigdy go nie commituj):

   ```dotenv
   DATABASE_URL="postgresql://postgres:TWOJE_HASLO@127.0.0.1:5432/freak_legends_api?serverVersion=18&charset=utf8"
   JWT_PASSPHRASE=dlugie_losowe_haslo
   ```

   Dla testów utwórz `.env.test.local` z tymi samymi dwiema zmiennymi (środowisko `test` nie czyta `.env.local`). Baza testowa dostaje automatycznie sufiks `_test`.

2. Wygeneruj klucze JWT (trafiają do `config/jwt/`, folder jest w `.gitignore`):

   ```bash
   php bin/console lexik:jwt:generate-keypair
   ```

   > Windows: jeśli pojawi się `error:80000003:system library::No such process`, wskaż plik `openssl.cnf` z paczki PHP:
   > `$env:OPENSSL_CONF="C:\php\8.5\extras\ssl\openssl.cnf"` (PowerShell) i uruchom polecenie ponownie.

3. Baza i migracje:

   ```bash
   php bin/console doctrine:database:create
   php bin/console doctrine:migrations:migrate
   ```

4. (opcjonalnie) Dane przykładowe – użytkownik `demo@freaklegends.local` / `password123` i 5 kolejnych z tym samym hasłem. Uwaga: polecenie czyści tabele.

   ```bash
   php bin/console doctrine:fixtures:load
   ```

5. Serwer:

   ```bash
   symfony serve
   ```

   Serwer ruszy na <http://127.0.0.1:8000> z PHP 8.5 (CLI wybiera wersję z `.php-version`). Bez Symfony CLI: `php -S 127.0.0.1:8000 -t public`.

Dokumentacja API (Swagger UI): <http://127.0.0.1:8000/api/docs>

## Endpointy

| Metoda | Ścieżka | Dostęp | Opis |
|---|---|---|---|
| `POST` | `/api/auth/register` | publiczny, limit 5 / 15 min na IP | Rejestracja: `email`, `nick` (3–16 znaków), `password` (min. 8). Zwraca 201 i użytkownika, 422 przy błędach walidacji lub zajętym email/nicku, 429 po przekroczeniu limitu. |
| `POST` | `/api/auth/login` | publiczny, limit 5 / min na email + IP | Logowanie: `email`, `password`. Ustawia httpOnly cookie `access_token` (JWT, 1 dzień, ścieżka `/api`) i `refresh_token` (30 dni, ścieżka `/api/auth`), body puste. |
| `POST` | `/api/auth/refresh` | publiczny | Refresh token z cookie (albo `refresh_token` w body) → nowe cookie `access_token` i `refresh_token` (stary przestaje działać). |
| `POST` | `/api/auth/logout` | publiczny | Unieważnia refresh token z cookie i kasuje oba cookie. Zawsze 204. |
| `GET` | `/api/me` | `ROLE_USER` (cookie albo Bearer JWT) | Zalogowany użytkownik. 401 bez tokena. |
| `POST` | `/api/characters` | `ROLE_USER` (cookie albo Bearer JWT) | Tworzy postać zalogowanego gracza. Body: `face`, `hair`, `beard`, `tattoo` (0–7), `skin` (0–4). Zwraca 201 i postać, 401 bez tokena, 409 gdy gracz ma już postać (`Character already exists.`), 422 przy brakującym polu lub wartości spoza zakresu. |
| `GET` | `/api/me/character` | `ROLE_USER` (cookie albo Bearer JWT) | Postać zalogowanego gracza: `id`, `nick`, `level`, `maxHp`, `experience` (`current`, `required`), `stamina` (`current`, `max`, `nextPointInSeconds`), `fightPoints` i `questEnergy` (to samo dla Punktów walki i energii misji), `stats` (dla każdej cechy `{base, items, total}`: bazowa, bonus z założonych przedmiotów i wartość końcowa, z której liczone są `maxHp` i walka), `wallet`, `appearance`, `equipment` (`gloves`, `shorts`, `shoes`, `accessory`: przedmiot albo `null`) i `backpack` (lista przedmiotów, maks. 6); przedmiot ma pola `id`, `slot`, `tier` (1–3), `level`, `name` (po polsku), `bonus` (`stat`, `value`), `price` (cena kupna w Cebulionach), `sellPrice` (25% ceny kupna w dół, min. 1). 200, 401 bez tokena, 404 gdy gracz nie ma postaci (`Character not found.`). |
| `GET` | `/api/me/opponents` | `ROLE_USER` (cookie albo Bearer JWT) | Rywale do pojedynku: 5 innych graczy z postacią, wylosowanych z 15 najbliższych poziomem (przy remisie liczbą Medali), rosnąco po poziomie. Każdy: `id` (id postaci), `nick`, `level`, `medals`, `maxHp`, `stats`, `look` (te same warianty co `appearance`). Nigdy nie zawiera pytającego; bez innych graczy pusta lista. 200, 401 bez tokena, 404 bez postaci. |
| `POST` | `/api/me/duels` | `ROLE_USER` (cookie albo Bearer JWT) | Pojedynek z innym graczem: body `{"opponentId": "<uuid postaci>"}`. Obrońca nie musi być online, walczy jego postać. Kosztuje 1 punkt walki (pobierany przed walką). Zwraca `attacker`, `defender` (`id`, `look`, `fighter`), `winner` (`attacker`/`defender`), `knockout`, `rounds` (`number`, `striker`, `damage`, `attackerHp`, `defenderHp`), `reward` (`experience`, `onions`, `medals` – faktyczna zmiana Medali atakującego), `level` i `medals` (`before`, `after`), `fightPointCost`. Wygrana: +10 Medali (+2 za każdy poziom, o który rywal jest wyższy), XP = 20 + 5 × poziom rywala, Cebuliony = 10 + 5 × poziom rywala; obrońca traci 5 Medali. Przegrana: −5 Medali, 25% XP, 0 Cebulionów; obrońca bez zmian. Medale nigdy poniżej 0 (portfel, `Wallet::changeMedals`). 200, 401 bez tokena, 404 bez postaci albo przy nieznanym rywalu (`Opponent not found.`), 409 przy braku punktów walki (`Za mało punktów walki: potrzeba 1, masz 0.`); ten sam rywal może być atakowany wielokrotnie, 422 przy pustym lub błędnym `opponentId` albo ataku na siebie (`Nie możesz walczyć sam ze sobą.`). |
| `POST` | `/api/me/character/training` | `ROLE_USER` (cookie albo Bearer JWT) | Trening cechy: body `{"stat": "strength"}` (`strength`, `endurance`, `technique`, `charisma`). Kosztuje 10 Kondychy i daje +1 do cechy. 200 i postać w tym samym formacie co `GET /api/me/character` (z nowym `maxHp`, gdy trenowana jest `endurance`), 401 bez tokena, 404 bez postaci, 409 przy za małej Kondysze (komunikat po polsku), 422 przy nieznanej lub brakującej cesze. |
| `GET` | `/api/me/shop` | `ROLE_USER` (cookie albo Bearer JWT) | Oferta sklepu: `tiles` (9 kafelków, przedmiot albo `null` po zakupie), `freeRerollInSeconds` (0 = darmowe odświeżenie dostępne), `rerollCost` (Złote Zęby). Oferta stoi, dopóki gracz jej nie odświeży; po awansie jest losowana na nowy poziom bez zmiany licznika darmowego odświeżenia. 200, 401 bez tokena, 404 bez postaci. |
| `POST` | `/api/me/shop/reroll` | `ROLE_USER` (cookie albo Bearer JWT) | Nowy towar, bez body: darmowy raz na 24 godziny od poprzedniego darmowego, w pozostałych przypadkach za 1 Złoty Ząb. 200 i nowa oferta, 401 bez tokena, 404 bez postaci, 409 bez Złotych Zębów (`Za mało Złotych Zębów: potrzeba 1, masz 0.`). |
| `POST` | `/api/me/shop/purchases` | `ROLE_USER` (cookie albo Bearer JWT) | Zakup kafelka: body `{"itemId": "1-3", "target": "backpack"}`, gdzie `target` to `backpack` (domyślnie) albo slot przedmiotu (`gloves`, `shorts`, `shoes`, `accessory`). Zakup do zajętego slotu przenosi założony przedmiot do plecaka. 200 i postać, 401 bez tokena, 404 bez postaci albo gdy przedmiotu nie ma w ofercie (`Tego przedmiotu nie ma w ofercie sklepu.`), 409 przy braku Cebulionów (`Za mało Cebulionów: potrzeba N, masz M.`) albo pełnym plecaku (`Plecak jest pełny (6 przedmiotów).`), 422 przy złym body albo slocie innym niż slot przedmiotu (`Ten przedmiot nie pasuje do tego slotu.`). |
| `POST` | `/api/me/inventory/sales` | `ROLE_USER` (cookie albo Bearer JWT) | Sprzedaż: body `{"source": {"type": "backpack", "index": 0}}` albo `{"source": {"type": "slot", "slot": "gloves"}}`. Przedmiot znika, Cebuliony za `sellPrice` trafiają do portfela, cechy liczą się od nowa. 200 i `{"character": <jak GET /api/me/character>, "earned": N}`, 401 bez tokena, 404 przy pustym miejscu plecaka albo slocie (`W tym miejscu plecaka nic nie ma.`, `W tym slocie nic nie masz.`), 409 bez postaci (`Najpierw stwórz postać.`), 422 przy złym formacie `source`. |
| `POST` | `/api/me/equipment/equip` | `ROLE_USER` (cookie albo Bearer JWT) | Zakłada przedmiot z plecaka: body `{"itemId": "1-3"}`. Przedmiot założony wcześniej w tym slocie wraca do plecaka; poziom nie ogranicza zakładania. 200 i postać, 401 bez tokena, 404 bez postaci albo gdy przedmiotu nie ma w plecaku (`Nie masz tego przedmiotu w plecaku.`), 422 przy brakującym lub niepoprawnym `itemId`. |
| `POST` | `/api/me/equipment/unequip` | `ROLE_USER` (cookie albo Bearer JWT) | Zdejmuje przedmiot do plecaka: body `{"slot": "gloves"}` (`gloves`, `shorts`, `shoes`, `accessory`). 200 i postać, 401 bez tokena, 404 bez postaci, 409 przy pustym slocie (`W tym slocie nic nie masz.`) albo pełnym plecaku, 422 przy nieznanym slocie. |
| `GET` | `/api/me/quests` | `ROLE_USER` (cookie albo Bearer JWT) | Tablica misji. `offers`: 3 misje, po jednej z profilu `experience`, `onions` i `item`, każda z `id`, `profile`, `category`, `length` (`short`, `medium`, `long`), `title`, `description`, `durationSeconds`, `energyCost`, `xpReward`, `onionsReward`, `itemReward` (przedmiot jak w sklepie albo `null`). `energy`: `current`, `max`, `secondsToNextPoint` (`null` przy pełnej). `active`: `null` albo misja z polami oferty oraz `startedAt`, `endsAt`, `remainingSeconds`, `claimable`, `speedUpCost` (Złote Zęby). `categories`: lista kategorii. 200, 401 bez tokena, 404 bez postaci (`character_not_found`). |
| `POST` | `/api/me/quests/start` | `ROLE_USER` (cookie albo Bearer JWT) | Start misji: body `{"offerId": "1-2"}`. Pobiera energię misji, czas liczy serwer. 200 i tablica, 404 przy nieznanej ofercie (`quest_offer_not_found`), 409 przy trwającej misji (`quest_active`) albo braku energii (`not_enough_quest_energy`), 422 bez `offerId`. |
| `POST` | `/api/me/quests/claim` | `ROLE_USER` (cookie albo Bearer JWT) | Odbiór skończonej misji, bez body. 200 i `reward` (`experience`, `onions`, `item`, `backpackIndex`: pierwszy wolny slot plecaka, w którym wylądował przedmiot, albo `null`), `level` (`before`, `after`), `quests` (tablica z 3 nowymi misjami). 409 przed końcem (`quest_in_progress`), bez misji (`quest_not_active`) albo przy pełnym plecaku (`backpack_full`; misja czeka wtedy dalej na odbiór). |
| `POST` | `/api/me/quests/speedup` | `ROLE_USER` (cookie albo Bearer JWT) | Kończy aktywną misję od razu za Złote Zęby: 1 za każde rozpoczęte 10 minut, które zostały. Bez body, nagrodę trzeba potem odebrać. 200 i tablica, 409 bez misji (`quest_not_active`), po jej końcu (`quest_already_finished`) albo bez Złotych Zębów (`not_enough_gold_teeth`). |
| `GET` | `/api/health` | publiczny | Stan API i połączenia z bazą: `{"status":"ok","db":"ok"}` (200) albo `{"status":"error","db":"error"}` (503). |
| `GET` | `/api/docs` | publiczny | Dokumentacja OpenAPI / Swagger UI. |

Wszystkie pozostałe ścieżki pod `/api` wymagają `ROLE_USER`. Hasło nigdy nie trafia do odpowiedzi, bo API zwraca osobny `UserResource` zbudowany z `UserView`, a nie encję. CORS przepuszcza tylko `http://localhost:3000` (`CORS_ALLOW_ORIGIN` w `.env`) i pozwala na credentials, więc front wysyła żądania z `credentials: 'include'`. Cookie mają `SameSite=Lax`, a `Secure` jest wyłączone w `dev` i `test` (parametry `auth.cookie.*` w `config/services.yaml`). Front musi wołać API pod `http://localhost:8000`, nie `127.0.0.1`, bo inaczej przeglądarka uzna je za inną stronę i nie wyśle cookie. Nagłówek `Authorization: Bearer` nadal działa.

## Misje

W kodzie kontekst nazywa się `Quest`. Błędy to `problem+json` z dodatkowym polem `code`. Liczby są w `QuestBalance` i `QuestEnergy`.

- **Energia misji:** maks. 100, 1 punkt co 5 minut, na start pełna. Nie jest powiązana z Kondychą ani Punktami walki.
- **Długość:** krótka 5 min / 5 energii, średnia 15 min / 10 energii, długa 30 min / 20 energii. `QUEST_DURATION_SCALE` skraca czas (np. `0.05`), ale nie zmienia kosztu energii ani nagród.
- **Nagrody:** główna nagroda profilu to 60% stawki za godzinę wygranych walk (XP: 80 + 20 × poziom, Cebuliony: 40 + 20 × poziom), poboczna 20%. Średnie misje płacą 90% tej stawki, długie 80%. Godzina misji zawsze daje mniej niż godzina wygranych walk, także po sprzedaży przedmiotów.
- **Przedmiot:** tylko w misjach profilu `item`, które są zawsze długie. Ma poziom gracza i pochodzi z generatora sklepu (`ItemGenerator`). Szanse na jakość 1 / 2 / 3: poziomy 1–4 80 / 20 / 0%, 5–9 70 / 25 / 5%, od 10 60 / 30 / 10%.

### Zmiana API względem zleceń

Migracja `Version20261216180000` daje każdej postaci pełną energię misji. Aktywne zlecenia zachowują czas i nagrodę, pozostałe oferty losują się od nowa przy pierwszym wejściu. Migrację można cofnąć.

| Było | Jest |
|---|---|
| `POST /api/me/quests/reroll` (nowe oferty za 1 Złoty Ząb) | usunięte (404), zamiast tego `POST /api/me/quests/speedup` |
| `rerollCost`, `canReroll` | usunięte, koszt przyspieszenia jest w `active.speedUpCost` |
| `reward.experience`, `reward.onions` w ofertach i aktywnej misji | `xpReward`, `onionsReward`, `itemReward` |
| start za darmo | start kosztuje `energyCost` |
| 2 / 10 / 30 min, po jednej z każdej długości | 5 / 15 / 30 min, po jednej z każdego profilu |

## Przykłady curl

```bash
# Health
curl http://127.0.0.1:8000/api/health
# {"status":"ok","db":"ok"}

# Rejestracja
curl -X POST http://127.0.0.1:8000/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{"email":"gracz@example.com","nick":"Cebulak","password":"tajnehaslo"}'

# Logowanie -> cookie access_token i refresh_token zapisane w cookies.txt
curl -X POST http://localhost:8000/api/auth/login -c cookies.txt \
  -H "Content-Type: application/json" \
  -d '{"email":"gracz@example.com","password":"tajnehaslo"}'

# Zalogowany użytkownik
curl http://localhost:8000/api/me -b cookies.txt

# Odświeżenie tokena
curl -X POST http://localhost:8000/api/auth/refresh -b cookies.txt -c cookies.txt

# Wylogowanie (204)
curl -X POST http://localhost:8000/api/auth/logout -b cookies.txt -c cookies.txt

# Utworzenie postaci (201)
curl -X POST http://localhost:8000/api/characters -b cookies.txt \
  -H "Content-Type: application/json" \
  -d '{"face":3,"hair":1,"beard":7,"tattoo":0,"skin":4}'

# Moja postać (200 albo 404)
curl http://localhost:8000/api/me/character -b cookies.txt
```

Odpowiedź z postacią (201 i 200):

```json
{
  "id": "01a1a83d-edcd-72a6-b36f-c1ed2127b9ee",
  "nick": "Cebulak",
  "level": 1,
  "maxHp": 15,
  "experience": {"current": 0, "required": 100},
  "stamina": {"current": 100, "max": 100, "nextPointInSeconds": null},
  "stats": {"strength": 1, "endurance": 1, "technique": 1, "charisma": 1},
  "wallet": {"onions": 100, "goldTeeth": 10, "reach": 0, "medals": 0},
  "appearance": {"face": 3, "hair": 1, "beard": 7, "skin": 4, "tattoo": 0}
}
```

## Testy i jakość kodu

```bash
php bin/phpunit                        # wszystkie testy
php bin/phpunit --testsuite unit       # tylko jednostkowe (bez bazy)
php bin/phpunit --testsuite integration # repozytoria Doctrine na bazie testowej
php bin/phpunit --testsuite functional # tylko funkcjonalne (baza freak_legends_api_test)
vendor/bin/phpstan analyse             # PHPStan, poziom 8
vendor/bin/deptrac analyse             # granice warstw DDD (pakiet deptrac/deptrac, następca qossmic/deptrac)
vendor/bin/php-cs-fixer fix --dry-run --diff
```

Testy funkcjonalne korzystają z `ApiTestCase` i klienta HTTP z API Platform (`tests/Functional/FunctionalTestCase.php`). Testy integracyjne i funkcjonalne działają na osobnej bazie `freak_legends_api_test`. Foundry (`ResetDatabase`, tryb `migrate`) raz na przebieg buduje ją od zera z migracji, a `dama/doctrine-test-bundle` zamyka każdy test w transakcji wycofywanej po teście, więc testy są od siebie niezależne i sprawdzają też same migracje. Dane logowania do niej są w `.env.test.local`. PHPStan korzysta z kontenera z `var/cache/dev`, więc po zmianach w konfiguracji uruchom najpierw `php bin/console cache:warmup`.

Testy jednostkowe nie mockują domeny: handlery i procesory dostają `InMemoryUserRepository` i `FakePasswordHasher` z `tests/Double/`.

## Architektura

Kod jest podzielony na **bounded contexty**: `Identity` (konta i logowanie), `Character` (postać gracza: tworzenie i odczyt) i `Shared` (shared kernel: `Uuid`, `UserId`, port `CurrentUser`, healthcheck). Kolejne konteksty gry, np. `Fight`, dochodzą jako nowe katalogi w `src/` o tej samej budowie.

Każdy kontekst ma 4 warstwy. Zależności idą tylko do środka:

| Warstwa | Co zawiera | Może zależeć od |
|---|---|---|
| `Domain` | Identity: agregat `User`, VO `Email`, `Nick`, `PlainPassword`, `HashedPassword`, porty `UserRepository` i `PasswordHasher`. Character: agregat `Character`, VO `CharacterId`, `Level`, `Stats`, `Wallet`, `Appearance`, `HitPoints`, port `CharacterRepository`. Shared: `Uuid`, `UserId` | tylko `Shared/Domain` (czysty PHP) |
| `Application` | Przypadki użycia: komendy (`RegisterUser`, `CreateCharacter`) i zapytania (`GetUser`, `GetMyCharacter`) z handlerami, read modele `UserView` i `CharacterView`, port `CurrentUser` (Shared) | `Domain`, PSR (`ClockInterface`) |
| `Infrastructure` | **Adaptery**: repozytoria Doctrine (`DoctrineUserRepository`, `DoctrineCharacterRepository`), typy Doctrine dla VO (`user_id`, `character_id`, `email`, `nick`, `hashed_password`), mapowanie XML z embeddables, `SecurityUser` + provider, hasher Symfony, refresh tokeny, fixtures | `Domain`, `Application`, framework |
| `Presentation` | Wejście HTTP: zasoby API Platform (`UserResource`, `RegisterUserInput`, `CharacterResource`, `CreateCharacterInput`), procesory/providery, kontrolery | `Application`, `Domain`, `Infrastructure`, framework |

Zasady:

- **Domena nie zna frameworka.** Doctrine mapuje ją z XML (`Infrastructure/Persistence/Doctrine/Mapping`), a Symfony Security widzi adapter `SecurityUser`, nie encję.
- **Reguły biznesowe są w Value Objects** (np. ksywa 3–16 znaków, hasło min. 8, email małymi literami). Walidator na `RegisterUserInput` powtarza je tylko po to, żeby API zwróciło od razu wszystkie błędy pól (422).
- **Unikalność** sprawdza `RegisterUserHandler`, a wyścig dwóch rejestracji naraz łapie unikalny indeks w bazie (`UserAlreadyExists`).
- **Porty → adaptery** są połączone w `config/services.yaml`.
- **Granice pilnuje Deptrac** (`deptrac.yaml`). Domena każdego kontekstu to osobna warstwa (`IdentityDomain`, `CharacterDomain`) i może zależeć wyłącznie od `SharedDomain`. Np. import klasy Symfony albo encji `User` w `Character/Domain` kończy się błędem.
- **Tabela `characters`**: `Stats`, `Wallet`, `Appearance` i `Level` są embeddables (kolumny bez prefiksu), `user_id` jest unikalny (jedna postać na konto, `CharacterAlreadyExists`) i ma klucz obcy `fk_characters_user_id` do `users(id)` z `ON DELETE CASCADE`. Klucz obcy dodaje listener schematu `CharacterOwnerForeignKey`, bo agregaty odwołują się do siebie tylko przez ID, bez asocjacji Doctrine.
- **`UserId` jest w shared kernel** (`Shared/Domain/Model`), więc `Character` odwołuje się do właściciela tylko przez to VO, bez zależności od encji `User`.
- **Nick gracza w odpowiedzi postaci** pochodzi z Identity przez port `Character\Application\Player\PlayerNicks`. Adapter `IdentityPlayerNicks` (Character/Infrastructure) woła `GetUserHandler`, więc nick nie jest kopiowany do tabeli `characters`, a Character dalej trzyma tylko `UserId`.
- **Zalogowany gracz** jest dostępny przez port `Shared\Application\Security\CurrentUser` (adapter `SymfonyCurrentUser` w Identity), więc `Character` nie zna `SecurityUser` ani JWT.
- **Postać na start** (`Character::create`): poziom 1, wszystkie cechy (`strength`, `endurance`, `technique`, `charisma`) = 1, 0 XP, portfel: 100 Cebulionów (`onions`), 10 Złotych Zębów (`goldTeeth`), pełna Kondycha (`stamina`, 100), 0 Zasięgów (`reach`), 0 Medali (`medals`). Kod i API używają nazw angielskich, polskie są tylko w interfejsie gry. `maxHp() = endurance × 10 + level × 5` (na starcie 15).
- **Kondycha** (`Stamina`): 0–100, odnawia się o 1 punkt co 3 minuty do 100. Regeneracja jest liczona leniwie, bez crona: w bazie są punkty (`stamina`) i czas ostatniego naliczonego punktu (`stamina_updated_at`), a bieżąca wartość wynika z upływu czasu (`Stamina::current($now)`). Czas daje `Psr\Clock\ClockInterface`, w testach `MockClock`. `Character::spendStamina($cost, $now)` najpierw dolicza regenerację, a przy braku punktów rzuca `InsufficientStamina`. API zwraca `nextPointInSeconds`, czyli sekundy do kolejnego punktu, albo `null` przy pełnej Kondysze.
- **Pojedynki** (kontekst Combat): `DuelHandler` toczy walkę `FightEngine` między postacią gracza (atakujący) a postacią rywala (obrońca), zapisuje nagrody obu stron i wpis w tabeli `duels` (`Duel`: kto, z kim, kiedy, wynik, zmiana Medali). Wpis zostaje jako historia pojedynków (pod ranking i historię walk). Tego samego rywala można atakować dowolnie często, ogranicza to tylko koszt w Punktach walki. Walki z NPC zostały usunięte. `bin/combat-simulation.php` drukuje tabelę % wygranych atakującego dla graczy poziomów 1–8 o równych cechach.
- **Przedmioty, sklep i ekwipunek** (kontekst Character): wszystkie liczby sklepu i ekwipunku są w `InventoryBalance` (9 kafelków, plecak 6, darmowe odświeżenie co 24 h, koszt odświeżenia 1 Złoty Ząb, sprzedaż za 25% ceny, min. 1, ceny i bonusy za poziom, szanse jakości). Przedmiot (`Item`) to egzemplarz wygenerowany na poziom postaci: slot wyznacza cechę (rękawice → siła, spodenki → kondycja, buty → technika, dodatek → charyzma), jakość 1–3 daje bonus 50/100/150% poziomu (min. +1) i cenę 15/40/100 Cebulionów × poziom. `ShopOffer` to 9 kafelków losowanych z `RandomIntProvider` (jakość 60/30/10%), które stoją do odświeżenia; po awansie albo przy ofercie z inną liczbą kafelków losuje się nowa. `Character::buy` (do plecaka albo prosto do slotu), `equip`, `unequip` i `sell(ItemSource)` pilnują Cebulionów, plecaka i slotów; przy błędzie postać się nie zmienia. `Character::effectiveStats()` to jedyne miejsce sumowania bonusów, z niego korzystają `maxHp()`, rozbicie cech w API i `Combatants::fighterOf`. Ekwipunek, plecak i oferta są zapisane w kolumnach JSON `characters.equipment`, `characters.backpack` i `characters.shop_offer`; migracja `Version20261206190000` sprzedała przedmioty ponad 6 miejsc w plecaku.
- **Punkty walki** (`FightPoints`): 0–10, odnawiają się o 1 punkt co 15 minut, start pełny, walka kosztuje 1 (`CombatBalance::FIGHT_POINT_COST`). Kondycha zostaje tylko na trening. Kolumny `fight_points` i `fight_points_updated_at`. Logikę leniwej regeneracji (`current`, `secondsToNextPoint`, `spend`) Kondycha i Punkty walki dziedziczą ze wspólnego `RegeneratingResource`; różnią się tylko maksimum, czasem na punkt i wyjątkiem braku (`InsufficientStamina`, `InsufficientFightPoints`).
- **Doświadczenie** (`Character::gainExperience`): próg na kolejny poziom to 100 × obecny poziom (`Level::requiredExperience()`). XP ponad próg przechodzi na następny poziom, jedno przyznanie może dać kilka awansów (np. 350 XP z poziomu 1 daje poziom 3 i 50 XP). API pokazuje postęp jako `experience: { current, required }`. Wygląd: `face`, `hair`, `beard`, `tattoo` 0–7, `skin` 0–4.

Przepływ rejestracji:

```
POST /api/auth/register
  → RegisterUserInput (walidacja pól)
  → RegisterUserProcessor (limit IP, mapowanie błędów na 422)
  → RegisterUserHandler (VO, unikalność, hash, User::register)
  → UserRepository ← DoctrineUserRepository
  → GetUserHandler → UserView → UserResource (JSON)
```

## Struktura

```
src/
  Identity/
    Domain/
      Model/          User (agregat), Email, Nick, PlainPassword, HashedPassword
      Repository/     UserRepository (port)
      Service/        PasswordHasher (port)
      Exception/      InvalidUserData, UserAlreadyExists, UserNotFound
    Application/
      Command/RegisterUser/   RegisterUserCommand + RegisterUserHandler
      Query/GetUser/          GetUserQuery + GetUserHandler + UserView
    Infrastructure/
      Persistence/Doctrine/   DoctrineUserRepository, Type/ (Email, Nick, HashedPassword), Mapping/User.orm.xml, Fixtures/
      Security/               SecurityUser, SecurityUserProvider, SymfonyPasswordHasher, RefreshToken
    Presentation/
      Api/                    UserResource, RegisterUserInput, State/ (RegisterUserProcessor, MeProvider)
  Character/
    Domain/
      Model/          Character (agregat), CharacterId, Level, Stats, Wallet, Appearance, HitPoints
      Repository/     CharacterRepository (port)
      Exception/      InvalidCharacterData, CharacterAlreadyExists, CharacterNotFound
    Application/
      Command/CreateCharacter/  CreateCharacterCommand + CreateCharacterHandler
      Query/GetMyCharacter/     GetMyCharacterQuery + GetMyCharacterHandler + CharacterView
      Player/                   PlayerNicks (port: nick gracza z Identity)
    Infrastructure/
      Persistence/Doctrine/   DoctrineCharacterRepository, Type/CharacterIdType, Mapping/ (Character + embeddables), Schema/CharacterOwnerForeignKey
      Identity/               IdentityPlayerNicks (adapter portu PlayerNicks)
    Presentation/
      Api/                    CharacterResource, CreateCharacterInput, Output/, State/ (CreateCharacterProcessor, MyCharacterProvider)
  Shared/
    Application/Security/     CurrentUser (port)
    Domain/
      Model/          Uuid, UserId
      Exception/      InvalidIdentifier
    Infrastructure/
      Persistence/Doctrine/Type/  UuidType (baza), UserIdType
    Presentation/Http/        HealthController
tests/
  Unit/         testy jednostkowe per kontekst i warstwa (VO Identity, Character i Shared, maxHp, wartości startowe postaci, handlery z repozytorium in-memory)
  Integration/  testy repozytoriów na bazie testowej (zapis i odczyt postaci, jedna postać na konto, klucz obcy, kaskada)
  Functional/   testy HTTP na ApiTestCase: register, login, refresh, me z tokenem i bez, postać (401, 201, 409, 422, 200, 404), health, docs, CORS
  Double/       InMemoryUserRepository, InMemoryCharacterRepository, InMemoryPlayerNicks, FakePasswordHasher, FixedCurrentUser, UserMother
  Factory/      fabryki Foundry
migrations/     migracje Doctrine
deptrac.yaml    reguły warstw
```
