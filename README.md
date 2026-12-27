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

Obecny etap projektu obejmuje działającą obsługę projektów oraz interfejsy
kolejnych modułów.

| Obszar | Co robi |
|---|---|
| Panel główny | Powitanie z liczbą otwartych zadań użytkownika, liczbą terminów na dziś i skrótami do zadań. Terminy zespołu, aktywne projekty i ogłoszenia z formatowaniem tekstu. |
| Projekty | Klikalne karty z terminem, klientem, kierownikiem, etapami i postępem. Wyszukiwanie i łączenie filtrów statusu, priorytetu, terminu, klienta, kierownika oraz postępu. |
| Zadania | Planowanie zadań na Kanbanie, przypisywanie kilku osób z zespołu i filtrowanie własnych zadań po projekcie. |
| Czas pracy | Logowanie czasu przy zadaniu, filtrowanie własnych wpisów po projekcie i miesiącu oraz podsumowania, edycja i usuwanie wpisów. |
| Konto | Logowanie, rejestracja i odzyskiwanie dostępu. Profil w pasku bocznym prowadzi do ustawień z sekcjami Profil, Wygląd, Powiadomienia i Bezpieczeństwo. |
| API JSON | Pobieranie i wyszukiwanie projektów oraz zadań z bazy. |

## Tech stack

| Warstwa | Technologie |
|---|---|
| Backend | PHP 8.3, architektura MVC |
| Widoki | HTML, szablony PHP |
| Baza danych | PostgreSQL 17 |
| Serwer HTTP | Nginx |
| Konteneryzacja | Docker Compose |

## Szybki start

Wymagany jest Git, Docker z Docker Compose oraz lokalny plik `.env` z konfiguracją usług.

```bash
git clone https://github.com/patrykprzybycinski/ProjectHub.git
cd ProjectHub
docker compose up --build -d
```

Przed uruchomieniem kontenerów przygotuj lokalny plik `.env` zgodnie ze zmiennymi używanymi w `docker-compose.yaml`.

Aplikacja: [http://localhost:8080](http://localhost:8080)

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

Dodawaj kolejne zmiany jako nowe pliki, np. `database/05-add-project-owner.sql`.
Runner wykonuje je w kolejności numerów. Skrypty SQL korzystają z transakcji
runnera. Umieszczaj w nich polecenia bez własnych `BEGIN` i `COMMIT`.
Zachowuj wykonane pliki w repozytorium. Zmiana ich treści jest wykrywana
przez sumy kontrolne. Przy przenoszeniu projektu pomiędzy systemami końce
linii CRLF i LF są traktowane jednakowo.

Logi oraz ręczne uruchomienie migracji są dostępne poniższymi poleceniami.

```bash
docker compose logs migrate
docker compose run --rm migrate
```

Zachowaj aktualne dane logowania istniejącego wolumenu w `.env`.

```mermaid
erDiagram
    PROJECTS |o..o{ TASKS : zawiera
    PROJECTS {
        bigint id PK
        varchar_150 title "NOT NULL"
        text description "NULL"
        varchar_20 status "planned, active, completed, cancelled"
        timestamptz created_at "NOT NULL"
        timestamptz updated_at "NOT NULL"
    }
    TASKS {
        bigint id PK
        bigint project_id FK "NULL, ON DELETE SET NULL"
        varchar_150 title "NOT NULL"
        varchar_20 status "pending, active, review, blocked, done"
        date start_date "NULL"
        date due_date "NULL"
        numeric estimate_hours "NULL"
        varchar_12 priority "low, normal, high"
        timestamptz created_at "NOT NULL"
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

### Sprawdzenie laboratorium

1. Uruchom `docker compose up -d --build`.
2. Sprawdź sterownik przez `docker compose exec php php --ri pdo_pgsql`.
3. Sprawdź tabelę poleceniem poniżej.

   ```bash
   docker compose exec db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB" -c "\d projects"'
   ```

4. Dodaj przez formularz trzy projekty ze statusami Planowane, W realizacji
   i Ukończono. Odśwież listę i sprawdź ich obecność.
5. Zmień nazwę i status jednego projektu, sprawdź datę ostatniej zmiany,
   a następnie usuń ten projekt.
6. Sprawdź wymuszenie statusu bezpośrednio w bazie. Polecenie ma zakończyć się
   błędem ograniczenia `projects_status_check`.

   ```bash
   docker compose exec db sh -c 'psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB"'
   ```

   ```sql
   INSERT INTO projects (title, status, code) VALUES ('Sprawdzenie statusu', 'invalid', 999999);
   ```

## Struktura projektu

```text
ProjectHub/
├── database/
│   ├── 01-create-projects.sql
│   ├── 02-create-users.sql
│   ├── 03-create-tasks.sql
│   ├── 04-seed-example-projects-and-tasks.sql
│   ├── 05-create-password-reset-tokens.sql
│   ├── 06-add-project-stages-and-team.sql
│   ├── 07-seed-kanban-tasks.sql
│   ├── 08-create-time-entries.sql
│   ├── 09-create-announcements.sql
│   ├── 10-expand-project-planning.sql
│   ├── 11-remove-demo-data.sql
│   ├── 12-add-account-settings.sql
│   ├── 13-allow-editable-project-codes.sql
│   ├── 14-add-cancelled-project-status.sql
│   ├── 15-link-time-entries-to-tasks.sql
│   ├── 16-expand-task-planning.sql
│   ├── 17-format-announcements.sql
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
│   │   ├── workspace-pickers.js
│   │   ├── workspace-sidebar.js
│   │   └── workspace-toast.js
│   ├── views/
│   │   ├── partials/
│   │   │   ├── csrf-field.html.php
│   │   │   ├── dashboard-my-work.html.php
│   │   │   ├── editor-actions.html.php
│   │   │   ├── editor-header.html.php
│   │   │   ├── project-editor.html.php
│   │   │   ├── project-filter.html.php
│   │   │   ├── task-editor.html.php
│   │   │   ├── task-estimate.html.php
│   │   │   └── time-entry-fields.html.php
│   │   ├── announcement-create.html.php
│   │   ├── dashboard.html.php
│   │   ├── forgot-password.html.php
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
│   ├── PasswordResetMailer.php
│   ├── TaskDetailsPage.php
│   └── routes.php
├── .gitignore
├── config.php
├── docker-compose.yaml
├── README.md
└── Routing.php
```

- `public/` zawiera punkt wejścia, style, skrypty i ikony. Szablony PHP są w `public/views/`, a wspólne fragmenty formularzy w `public/views/partials/`.
- `src/` zawiera kontrolery, modele i repozytoria. `src/routes.php` definiuje trasy, a `Routing.php` dopasowuje żądania do kontrolerów.
- `database/` zawiera migracje SQL i skrypt, który uruchamia je w kolejności.
- `docker/` zawiera obrazy usług i konfigurację Nginx. Serwisy łączy `docker-compose.yaml`.
- Lokalny plik `.env` zawiera ustawienia usług. Git go ignoruje.

## Zasady developmentu

- Osobny branch dla każdej funkcji lub zmiany.
- Małe, logiczne commity.
- Prefiksy commitów: `feat`, `fix`, `docs`, `refactor`, `test`, `chore`.
- Sekrety wyłącznie w lokalnym pliku `.env`, poza repozytorium.

## Autorzy

- **Patryk Przybyciński** — autor projektu, rozwój i utrzymanie repozytorium.
