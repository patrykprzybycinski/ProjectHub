# ProjectHub

**Projekty, zadania i czas pracy w jednym miejscu.**

ProjectHub to aplikacja webowa do organizacji pracy zespołu. Pozwala tworzyć
projekty, opisywać ich zakres i śledzić status realizacji. Panel główny,
lista zadań i widok czasu pracy tworzą wspólną przestrzeń do planowania
codziennych obowiązków.

Projekt rozwijam w ramach zajęć z Wdrażania Projektów i Aplikacji Internetowych.
Backend wykorzystuje PHP 8.3 i architekturę MVC, a dane projektów są zapisywane
w PostgreSQL. Aplikacja ma wspólny układ widoków, jasny i ciemny motyw oraz
responsywny interfejs. Środowisko z Nginx, PHP-FPM i bazą danych uruchamia
Docker Compose.

## Funkcje

| Obszar | Co robi |
|---|---|
| Panel główny | Powitanie z liczbą otwartych zadań użytkownika, liczbą terminów na dziś i skrótami do zadań. Terminy zespołu, aktywne projekty i ogłoszenia z formatowaniem tekstu. |
| Projekty | Klikalne karty z terminem, klientem, kierownikiem, etapami i postępem. Wyszukiwanie i łączenie filtrów statusu, priorytetu, terminu, klienta, kierownika oraz postępu. |
| Zadania | Planowanie zadań na Kanbanie, przypisywanie kilku osób z zespołu i filtrowanie własnych zadań po projekcie. |
| Gantt | Harmonogram projektu z rozwijanymi etapami, terminami i postępem zadań. Oś czasu można przeglądać w skali dni, tygodni lub miesięcy. |
| Czas pracy | Logowanie czasu przy zadaniu, filtrowanie własnych wpisów po projekcie i miesiącu oraz podsumowania, edycja i usuwanie wpisów. |
| Konto | Logowanie, rejestracja i odzyskiwanie dostępu. Profil w pasku bocznym prowadzi do ustawień z sekcjami Profil, Wygląd, Powiadomienia i Bezpieczeństwo. |
| API JSON | Pobieranie i wyszukiwanie projektów oraz zadań z bazy. |

## Tech stack

| Warstwa | Technologie |
|---|---|
| Backend | PHP 8.3, architektura MVC |
| Frontend | HTML, CSS, JavaScript i szablony PHP renderowane na serwerze |
| Baza danych | PostgreSQL 17 |
| Serwer HTTP | Nginx |
| Konteneryzacja | Docker Compose |

## Szybki start

Wymagany jest Git oraz Docker z wtyczką Docker Compose. Dla nowej instalacji
skopiuj `.env.example` do `.env`. Wartości w przykładzie są przeznaczone do
lokalnego uruchomienia. Ustaw własne hasła przed użyciem poza komputerem.

```bash
git clone https://github.com/patrykprzybycinski/ProjectHub.git
cd ProjectHub
cp .env.example .env
docker compose up --build -d
```

| Usługa | Adres lub port domyślny | Konfiguracja |
|---|---|---|
| ProjectHub | http://localhost:8080 | `APP_HOST`, `APP_PORT` i `APP_URL` używany w linkach resetu hasła |
| PostgreSQL | `localhost:5433` na hoście oraz `db:5432` w Compose | `POSTGRES_PORT`, `POSTGRES_DB`, `POSTGRES_USER`, `POSTGRES_PASSWORD` |
| Mailpit | http://localhost:8025 | `MAILPIT_PORT` |
| pgAdmin | http://localhost:5050 | `PGADMIN_PORT`, `PGADMIN_DEFAULT_EMAIL`, `PGADMIN_DEFAULT_PASSWORD` |

Compose zapisuje dane PostgreSQL w wolumenie `pg-data`. Przy ponownym
uruchomieniu istniejącego środowiska zachowaj dotychczasowe dane połączenia. Plik
`.env` jest pomijany przez Git i wykluczony z kontekstu budowy obrazu.

## Architektura

Nginx przekazuje żądania PHP do `public/index.php`. Punkt wejścia inicjalizuje
sesję i PDO, składa zależności kontrolerów i uruchamia `Routing.php` z trasami
z `src/routes.php`. Kontrolery sprawdzają uprawnienia i walidują dane, a
modele opisują reguły danych. Repozytoria wykonują SQL i mapują rekordy
PostgreSQL. Odpowiedź wraca jako strona z `public/views/`, JSON lub
przekierowanie. Arkusze CSS oraz skrypty JS odpowiadają za interfejs.

### Przepływ dodawania projektu

1. Formularz z `public/views/project-create.html.php` wysyła `POST /projects` z tokenem CSRF.
2. Router przekazuje żądanie zalogowanej osoby do `ProjectController::store()`. Kontroler sprawdza token, harmonogram, unikalność kodu przy zapisie i tworzy model `Project`.
3. `ProjectRepository::save()` zapisuje projekt oraz powiązane etapy i członków w jednej transakcji.
4. Po zapisie odpowiedź `303` kieruje do `GET /projects/{id}`. Kontroler pobiera zapisany projekt i renderuje szczegóły. Błąd formularza zwraca `422` z komunikatem przy formularzu.

### Wybrane trasy

| Metoda i ścieżka | Zastosowanie |
|---|---|
| `GET /projects?q=biblioteka&status=active` | Lista z filtrem i wyszukiwaniem |
| `GET /projects/{id}/stages/{stage}` | Kanban wybranego etapu |
| `GET /gantt` | Oś czasu projektu z filtrami `project`, `status`, `scale` i `date` |
| `POST /projects/{id}/stages/{stage}/tasks/{taskId}/move` | Zmiana kolumny. Przy `Accept: application/json` zwraca identyfikator zadania, zapisany status i komunikat |
| `GET /dashboard/my-work` | JSON z liczbą zadań, terminami na dziś i fragmentem HTML odświeżanym na panelu |
| `POST /tasks/{taskId}/time` | Zapis własnego czasu przez osobę przypisaną do zadania |
| `GET /api/projects`, `POST /api/projects/search` | Lista i wyszukiwanie projektów w JSON |
| `POST /logout` | Usunięcie sesji po sprawdzeniu CSRF i wygaśnięcie cookie |

### Role i uprawnienia

| Operacja | Użytkownik `USER` | Administrator `ADMIN` |
|---|---|---|
| Przeglądanie wspólnych projektów i zadań, dodawanie ogłoszeń | Tak | Tak |
| Utworzenie projektu | Zostaje jego kierownikiem | Może wskazać kierownika lub zostawić puste pole |
| Edycja, anulowanie, usunięcie projektu oraz dodawanie i edycja zadań | Kierownik projektu | Tak |
| Zmiana kolumny Kanbana | Kierownik projektu lub osoba przypisana do zadania | Tak |
| Logowanie czasu | Osoba przypisana do zadania | Osoba przypisana do zadania |
| Edycja i usuwanie wpisów czasu | Własne wpisy | Własne wpisy |

Po migracji istniejące i nowo zarejestrowane konta mają rolę `USER`.
Istniejącym projektem bez kierownika zarządza administrator i może przypisać
kierownika. Rolę administratora dla własnego środowiska może nadać operator
bazy aktualizacją `users.role` dla zweryfikowanego konta. Aplikacja odczytuje
rolę z bazy przy chronionym żądaniu. Niedozwolona operacja zwraca `403`.
Żądania JSON i operacje zapisu bez ważnej sesji zwracają `401`, a wejście na
chronioną stronę bez sesji kieruje do logowania.

```sql
UPDATE users SET role = 'ADMIN' WHERE email = 'adres-zarejestrowanego-konta@example.com';
```

## Projekty w PostgreSQL

W lokalnym `.env` ustaw `POSTGRES_DB`, `POSTGRES_USER`, `POSTGRES_PASSWORD`,
`PGADMIN_DEFAULT_EMAIL` i `PGADMIN_DEFAULT_PASSWORD`.
PHP otrzymuje zmienne `POSTGRES_*` z Docker Compose. Połączenie używa hosta
`db` i wewnętrznego portu `5432`. Port `5433` służy klientom na komputerze hosta.

Uruchomienie środowiska wykonuje również brakujące migracje bazy.

```bash
docker compose up -d --build
```

Compose czeka na gotowość PostgreSQL, uruchamia usługę `migrate`, a po jej
poprawnym zakończeniu uruchamia PHP. Migracje dotyczą zarówno nowej bazy,
jak i istniejącego wolumenu. Pierwsze dwa skrypty tworzą tabele `projects`
i `users`, jeżeli jeszcze ich brakuje, zachowując dotychczasowe rekordy.
Po wykonaniu migracji nowa baza jest gotowa do dodawania własnych danych.
Migracja `11-remove-demo-data.sql` rozpoznaje rekordy demonstracyjne po czasie
transakcji zapisanym w historii migracji. Zachowuje projekty zmienione
po utworzeniu lub powiązane z własnymi zadaniami albo członkami zespołu.

Tabela `schema_migrations` zapisuje nazwę pliku, sumę SHA-256 i datę wykonania.
Każda migracja oraz jej wpis w historii są zapisywane w jednej transakcji.
Błąd wycofuje bieżącą migrację i zatrzymuje uruchomienie zależnej usługi PHP.
Blokada PostgreSQL chroni przed równoczesnym wykonaniem tych samych migracji.

Zmiany schematu dodawaj jako kolejne numerowane pliki w `database/migrations/`.
Skrypt `database/migrate.php` wykonuje je w kolejności numerów i otwiera
transakcję dla każdego pliku. Pomijaj własne polecenia `BEGIN` i `COMMIT`.
Zachowuj wykonane pliki w repozytorium. Zmiana ich treści jest wykrywana
przez sumy kontrolne. Przy przenoszeniu projektu pomiędzy systemami końce
linii CRLF i LF są traktowane jednakowo.

Logi oraz ręczne uruchomienie migracji są dostępne poniższymi poleceniami.

```bash
docker compose logs migrate
docker compose run --rm migrate
```

### Diagram ERD

Klucze złożone oznaczono na poszczególnych kolumnach. Zadanie może być
odpięte od projektu i etapu. Wpis czasu zachowuje się po usunięciu zadania.
Tabela `schema_migrations` przechowuje historię zmian schematu.

```mermaid
erDiagram
    USERS |o..o{ PROJECTS : "kieruje"
    USERS ||--o{ PROJECT_MEMBERS : "należy"
    PROJECTS ||--o{ PROJECT_MEMBERS : "ma członków"
    PROJECTS ||--o{ PROJECT_STAGES : "ma etapy"
    PROJECTS |o..o{ TASKS : zawiera
    PROJECT_STAGES |o..o{ TASKS : grupuje
    TASKS ||--o{ TASK_ASSIGNEES : "ma przypisania"
    PROJECT_MEMBERS ||--o{ TASK_ASSIGNEES : "otrzymuje zadania"
    USERS ||--o{ TIME_ENTRIES : "zapisuje"
    TASKS |o..o{ TIME_ENTRIES : "zbiera czas"
    USERS |o..o{ ANNOUNCEMENTS : "publikuje"
    USERS ||--o| PASSWORD_RESET_TOKENS : "ma token"
    USERS {
        bigint id PK
        varchar email UK
        varchar password_hash
        timestamptz created_at
        varchar display_name
        boolean notify_tasks
        boolean notify_deadlines
        boolean notify_announcements
        varchar role
    }
    PROJECTS {
        bigint id PK
        integer code UK
        varchar title
        text description
        varchar status
        timestamptz created_at
        timestamptz updated_at
        date start_date
        date due_date
        bigint manager_id FK
        varchar client
        varchar priority
    }
    PROJECT_STAGES {
        bigint project_id PK, FK
        smallint position PK
        varchar name
        date due_date
    }
    PROJECT_MEMBERS {
        bigint project_id PK, FK
        bigint user_id PK, FK
    }
    TASKS {
        bigint id PK
        bigint project_id FK "również część FK do etapu"
        smallint stage FK "z project_id"
        varchar title
        varchar status
        date due_date
        timestamptz created_at
        varchar description
        date start_date
        numeric estimate_hours
        varchar priority
    }
    TASK_ASSIGNEES {
        bigint task_id PK, FK
        bigint user_id PK, FK
        bigint project_id FK "w obu kluczach obcych"
    }
    TIME_ENTRIES {
        bigint id PK
        bigint user_id FK
        date worked_on
        smallint minutes
        varchar description
        bigint task_id FK
    }
    ANNOUNCEMENTS {
        bigint id PK
        bigint author_id FK
        varchar title
        varchar message
        timestamptz created_at
        varchar font
        jsonb formatting
    }
    PASSWORD_RESET_TOKENS {
        bigint user_id PK, FK
        varchar token_hash UK
        timestamptz requested_at
        timestamptz expires_at
    }
    SCHEMA_MIGRATIONS {
        varchar version PK
        char checksum
        timestamptz executed_at
    }
```

Konfigurację odczytuje `config.php`. `src/Database.php` tworzy PDO,
`src/repositories/ProjectRepository.php` wykonuje SQL, a `src/models/Project.php`
reprezentuje rekord. Router korzysta z fabryki kontrolerów zdefiniowanej
w `public/index.php`, która przekazuje gotowe repozytorium. Definicje tras i wymagania dostępu są w `src/routes.php`.

Formularz `/projects/new` zapisuje dane projektu, klienta, kierownika, zespół,
priorytet i harmonogram. Formularz podpowiada pierwszy wolny kod od `00001`.
Kod jest unikalny i można go zmienić podczas tworzenia lub edycji projektu.
Dotychczasowe kody sześciocyfrowe zachowują swoje wartości. Projekt może mieć
od 1 do 10 etapów z własnymi terminami. Domyślnie ma pięć etapów. Formularze
obszaru roboczego mają wspólne listy rozwijane i kalendarze ProjectHub w jasnym
i ciemnym motywie. Bez JavaScriptu działają standardowe pola przeglądarki.

Kliknięcie dowolnego miejsca na karcie otwiera szczegóły projektu. Lista
umożliwia wyszukiwanie po nazwie, kodzie, kliencie lub kierowniku oraz
łączenie filtrów. Termin końcowy można filtrować według zaległości, najbliższych
7 lub 30 dni oraz braku terminu. Na karcie można edytować projekt i po potwierdzeniu
zmienić jego status na „Anulowany”. Anulowany projekt nadal zawiera swoje
zadania, a status można zmienić w edycji. Usuwanie jest dostępne w szczegółach.
Tablica Kanban każdego etapu ma pięć kolumn: Do zrobienia, W toku,
Do weryfikacji, Zablokowane i Zakończone. Kolumny wypełniają wolne miejsce
w pionie. Na węższych ekranach tablicę można przewijać w poziomie.
Formularze modyfikujące dane korzystają z tokenu CSRF i przekierowania HTTP 303
po udanym zapisie. Odpowiedź API `GET /api/projects` oraz
`POST /api/projects/search` również korzysta z bazy. Pole JSON `name` zachowuje
nazwę projektu, `statusCode` zawiera kod statusu. `progress` ma wartość `100`
dla ukończonego projektu i `null` dla pozostałych statusów.

Zadanie dodaje się w oknie nad tablicą Kanban konkretnego etapu. Formularz
przypisuje zadanie do projektu i etapu tej tablicy. Można wybrać kilka osób
z zespołu projektu, dodać opis, termin rozpoczęcia i zakończenia, estymację
w godzinach i priorytet. Widok `/tasks` pokazuje zadania przypisane do
zalogowanej osoby. Tablice projektów i API obejmują zadania zespołu.
Kliknięcie karty w Kanbanie otwiera szczegóły i edycję zadania. Pasek na karcie
pokazuje łączny zalogowany czas względem estymacji. Osoby przypisane do zadania
mogą zapisywać czas w szczegółach, gdzie jest też historia wpisów zespołu.
Edycja otwiera się nad szczegółami zadania, a historia pokazuje do dwóch wpisów
przed przewinięciem pozostałych.

W zakładce Gantt wybierz projekt i skalę osi czasu. Pasek zadania obejmuje datę
rozpoczęcia i zakończenia. Sam termin pokazuje romb, a sam start kółko. Termin
etapu również ma postać rombu. Gdy w projekcie brakuje daty, widok może uzupełnić
ją z terminów zadań lub etapów. Zadania bez dat pozostają na liście. Nazwy i
znaczniki otwierają istniejące widoki projektu, etapu lub zadania.

„Mój czas” pokazuje własne wpisy wraz z zadaniem, projektem i etapem. Wybór
miesiąca we wspólnym kalendarzu pokazuje sumę za ten okres z uwzględnieniem wybranego projektu. Wpisy sprzed
tej zmiany nadal są dostępne. Potwierdzenia akcji pojawiają się u dołu ekranu.

Rejestracja wymaga nazwy użytkownika, adresu e-mail, hasła i jego potwierdzenia.
Podana nazwa pojawia się w pasku bocznym, przy wyborze kierownika i członków
zespołu oraz przy osobach przypisanych do zadań. Można ją zmienić w sekcji Profil.
Istniejące konta bez nazwy są wyświetlane jako „Użytkownik #ID”. Adres e-mail
służy do logowania i odzyskiwania dostępu. Sekcja
Powiadomienia zapisuje osobne preferencje dotyczące zadań przypisanych do
użytkownika, terminów w ciągu siedmiu dni oraz ogłoszeń. Wybrane informacje
są pokazywane w aplikacji na stronie ustawień. Wysyłka powiadomień e-mail
nie jest jeszcze dostępna.

## Dane demonstracyjne

Dane zawierają fikcyjne konta, jeden projekt, pięć etapów, sześć zadań, trzy
wpisy czasu i ogłoszenia. Daty zadań liczone są od dnia importu. Te konta są
przeznaczone wyłącznie do odizolowanego demo.

| Konto | Hasło demonstracyjne | Dostęp w projekcie |
|---|---|---|
| `admin@projecthub.example` | `ProjectHubDemo-Admin!` | Administrator |
| `kierownik@projecthub.example` | `ProjectHubDemo-User!` | Kierownik projektu biblioteki |
| `zespol@projecthub.example` | `ProjectHubDemo-Guest!` | Osoba przypisana do zadania „Formularz zgłoszenia” |

### Wczytanie danych do lokalnego ProjectHub

Uruchom ProjectHub zgodnie z sekcją [Szybki start](#szybki-start).
Na lokalnej bazie przeznaczonej do prezentacji wykonaj poniższe polecenie
raz, po zakończeniu migracji.

```bash
docker compose exec -T db sh -c 'psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB"' < database/demo/seed.sql
```

Otwórz [http://localhost:8080](http://localhost:8080). Zaloguj się jako członek
zespołu, otwórz etap Realizacja i przenieś „Formularz zgłoszenia” do weryfikacji.
W szczegółach zadania zaloguj czas, a następnie znajdź go na ekranie „Mój czas”.
Porównaj dostęp do edycji projektu na koncie członka zespołu i kierownika.

### Import pojedynczego pliku SQL

[`database/demo/export.sql`](database/demo/export.sql) odtwarza schemat,
historię migracji i dane demonstracyjne w pustej bazie PostgreSQL 17.
Ten import zastępuje uruchomienie migracji i `seed.sql` dla tej bazy.

```bash
psql -v ON_ERROR_STOP=1 -d projecthub_demo -f database/demo/export.sql
```

Po dodaniu migracji odśwież eksport z katalogu repozytorium poleceniem
`php database/demo/export.php > database/demo/export.sql`.

## Testy

Testy jednostkowe sprawdzają role, przypisania do zadań, walidację projektu,
daty i tokeny CSRF. Działają z PHP 8.3 bez bazy i dodatkowych zależności.

```bash
php tests/run.php
docker compose exec -T php php /app/tests/run.php
```

Test HTTP używa uruchomionej instancji z danymi demo. Sprawdza logowanie,
odpowiedzi `401`, `403` i `422`, JSON panelu i Kanbana, wygaszenie cookie oraz
przekierowanie do logowania po zakończeniu sesji. Zmienia kolumnę zadania
i przywraca jej wartość przed wylogowaniem.

```bash
docker compose exec -T php php /app/tests/demo-http.php http://server
```

## Struktura projektu

```text
ProjectHub/
├── database/
│   ├── migrations/
│   │   ├── 01-create-projects.sql
│   │   ├── 02-create-users.sql
│   │   ├── 03-create-tasks.sql
│   │   ├── 04-seed-example-projects-and-tasks.sql
│   │   ├── 05-create-password-reset-tokens.sql
│   │   ├── 06-add-project-stages-and-team.sql
│   │   ├── 07-seed-kanban-tasks.sql
│   │   ├── 08-create-time-entries.sql
│   │   ├── 09-create-announcements.sql
│   │   ├── 10-expand-project-planning.sql
│   │   ├── 11-remove-demo-data.sql
│   │   ├── 12-add-account-settings.sql
│   │   ├── 13-allow-editable-project-codes.sql
│   │   ├── 14-add-cancelled-project-status.sql
│   │   ├── 15-link-time-entries-to-tasks.sql
│   │   ├── 16-expand-task-planning.sql
│   │   ├── 17-format-announcements.sql
│   │   └── 18-add-user-roles.sql
│   ├── demo/
│   │   ├── export.php
│   │   ├── export.sql
│   │   └── seed.sql
│   └── migrate.php
├── docker/
│   ├── db/
│   │   └── Dockerfile
│   ├── nginx/
│   │   ├── Dockerfile
│   │   └── nginx.conf
│   └── php/
│       └── Dockerfile
├── public/
│   ├── css/
│   │   ├── style.css
│   │   ├── workspace-gantt.css
│   │   ├── workspace.css
│   │   └── workspace-pickers.css
│   ├── icons/
│   │   └── workspace.svg
│   ├── js/
│   │   ├── announcement-editor.js
│   │   ├── dashboard-my-work.js
│   │   ├── login-intro.js
│   │   ├── project-kanban.js
│   │   ├── project-stages.js
│   │   ├── task-filters.js
│   │   ├── task-project-options.js
│   │   ├── task-time-history.js
│   │   ├── theme.js
│   │   ├── workspace-account.js
│   │   ├── workspace-editor.js
│   │   ├── workspace-gantt.js
│   │   ├── workspace-pickers.js
│   │   ├── workspace-sidebar.js
│   │   └── workspace-toast.js
│   ├── views/
│   │   ├── partials/
│   │   │   ├── csrf-field.html.php
│   │   │   ├── dashboard-my-work.html.php
│   │   │   ├── editor-actions.html.php
│   │   │   ├── editor-header.html.php
│   │   │   ├── gantt-row.html.php
│   │   │   ├── project-editor.html.php
│   │   │   ├── project-filter.html.php
│   │   │   ├── task-editor.html.php
│   │   │   ├── task-estimate.html.php
│   │   │   └── time-entry-fields.html.php
│   │   ├── announcement-create.html.php
│   │   ├── dashboard.html.php
│   │   ├── forgot-password.html.php
│   │   ├── gantt.html.php
│   │   ├── layout.html.php
│   │   ├── login.html.php
│   │   ├── not-found.html.php
│   │   ├── project-board.html.php
│   │   ├── project-cancel.html.php
│   │   ├── project-create.html.php
│   │   ├── project.html.php
│   │   ├── projects.html.php
│   │   ├── register.html.php
│   │   ├── reset-password.html.php
│   │   ├── server-error.html.php
│   │   ├── settings.html.php
│   │   ├── task-create.html.php
│   │   ├── task-details.html.php
│   │   ├── task-list.html.php
│   │   ├── tasks.html.php
│   │   ├── theme-toggle.html.php
│   │   ├── time-entry-form.html.php
│   │   ├── time.html.php
│   │   └── workspace-discard.html.php
│   └── index.php
├── src/
│   ├── controllers/
│   │   ├── AppController.php
│   │   ├── AuthController.php
│   │   ├── DashboardController.php
│   │   ├── DefaultController.php
│   │   ├── GanttController.php
│   │   ├── ProjectController.php
│   │   ├── TaskController.php
│   │   ├── TimeEntryController.php
│   │   └── WorkspaceApiController.php
│   ├── models/
│   │   ├── Project.php
│   │   ├── Task.php
│   │   ├── TimeEntry.php
│   │   └── User.php
│   ├── repositories/
│   │   ├── AnnouncementRepository.php
│   │   ├── NotificationRepository.php
│   │   ├── ProjectRepository.php
│   │   ├── TaskRepository.php
│   │   ├── TimeEntryRepository.php
│   │   └── UserRepository.php
│   ├── Database.php
│   ├── GanttSchedule.php
│   ├── GanttTimeline.php
│   ├── PasswordResetMailer.php
│   ├── TaskDetailsPage.php
│   ├── WorkspaceAccess.php
│   └── routes.php
├── tests/
│   ├── demo-http.php
│   └── run.php
├── .dockerignore
├── .env.example
├── .gitignore
├── config.php
├── docker-compose.yaml
├── README.md
└── Routing.php
```

- `public/` zawiera punkt wejścia, style, skrypty i ikony. Szablony PHP są w `public/views/`, a wspólne fragmenty formularzy w `public/views/partials/`.
- `src/` zawiera kontrolery, modele i repozytoria. `src/routes.php` definiuje trasy, a `Routing.php` dopasowuje żądania do kontrolerów.
- `database/migrations/` zawiera numerowane migracje SQL, a `database/demo/` dane demonstracyjne i narzędzia eksportu. Migracje uruchamia `database/migrate.php`.
- `docker/` zawiera obrazy usług i konfigurację Nginx. Serwisy łączy `docker-compose.yaml`.
- Lokalny plik `.env` zawiera ustawienia usług. Git go ignoruje.

## Zasady developmentu

- Osobny branch dla każdej funkcji lub zmiany.
- Małe, logiczne commity.
- Prefiksy commitów: `feat`, `fix`, `docs`, `refactor`, `test`, `chore`.
- Sekrety wyłącznie w lokalnym pliku `.env`, poza repozytorium.

## Autorzy

- **Patryk Przybyciński** — autor projektu, rozwój i utrzymanie repozytorium.
