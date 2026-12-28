\set ON_ERROR_STOP on

SET TIME ZONE 'Europe/Warsaw';
SET client_encoding TO 'UTF8';

CREATE TABLE schema_migrations (
    version VARCHAR(255) PRIMARY KEY,
    checksum CHAR(64) NOT NULL,
    executed_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

BEGIN;
CREATE TABLE IF NOT EXISTS projects (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    description TEXT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'planned',
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT projects_status_check
        CHECK (status IN ('planned', 'active', 'completed')),
    CONSTRAINT projects_title_check CHECK (length(trim(title)) > 0)
);

CREATE INDEX IF NOT EXISTS projects_status_idx ON projects (status);
CREATE INDEX IF NOT EXISTS projects_created_at_idx ON projects (created_at DESC);
INSERT INTO schema_migrations (version, checksum) VALUES ('01-create-projects.sql', '01a649d1ed16b87231e30d2528f85de44f09f096799a2190dfaae17e2f75c1c9');
COMMIT;

BEGIN;
CREATE TABLE IF NOT EXISTS users (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    email VARCHAR(254) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT users_email_unique UNIQUE (email),
    CONSTRAINT users_email_normalized CHECK (email = lower(trim(email))),
    CONSTRAINT users_email_not_empty CHECK (length(email) > 0)
);
INSERT INTO schema_migrations (version, checksum) VALUES ('02-create-users.sql', 'b76aaa50b75353e299147d9b1db5995571cf19594998a59a9addb985de0b9606');
COMMIT;

BEGIN;
CREATE TABLE tasks (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    project_id BIGINT REFERENCES projects (id) ON DELETE SET NULL,
    title VARCHAR(150) NOT NULL CHECK (length(trim(title)) > 0),
    status VARCHAR(20) NOT NULL DEFAULT 'pending'
        CHECK (status IN ('pending', 'active', 'done')),
    due_date DATE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX tasks_project_id_idx ON tasks (project_id);
INSERT INTO schema_migrations (version, checksum) VALUES ('03-create-tasks.sql', '9b620ab1cbf9e56f3421b28658e2f047fcff45d25c06244caaac6252208bf0f3');
COMMIT;

BEGIN;
WITH example_projects AS (
    INSERT INTO projects (title, description, status)
    VALUES
        ('Odświeżenie strony firmowej', 'Nowa strona główna oraz aktualizacja treści i nawigacji.', 'active'),
        ('Portal zgłoszeń wewnętrznych', 'Formularz zgłoszeń i panel do śledzenia ich realizacji.', 'planned'),
        ('Raporty sprzedażowe', 'Zestawienie wyników i eksport raportów miesięcznych.', 'completed')
    RETURNING id, title
)
INSERT INTO tasks (project_id, title, status, due_date)
SELECT example_projects.id, example_tasks.title, example_tasks.status, CURRENT_DATE + example_tasks.days
FROM example_projects
JOIN (VALUES
    ('Odświeżenie strony firmowej', 'Przygotowanie makiet', 'active', 2),
    ('Odświeżenie strony firmowej', 'Aktualizacja treści', 'pending', 5),
    ('Odświeżenie strony firmowej', 'Przegląd nawigacji', 'done', -1),
    ('Portal zgłoszeń wewnętrznych', 'Rozpisanie wymagań', 'active', 3),
    ('Portal zgłoszeń wewnętrznych', 'Projekt formularza zgłoszeń', 'pending', 8),
    ('Raporty sprzedażowe', 'Eksport raportu do CSV', 'done', -5),
    ('Raporty sprzedażowe', 'Testy końcowe', 'done', -2)
) AS example_tasks (project_title, title, status, days)
    ON example_tasks.project_title = example_projects.title;
INSERT INTO schema_migrations (version, checksum) VALUES ('04-seed-example-projects-and-tasks.sql', '28babb87f72ba476cf651832fc47ba70bce9cdf779cbe0d10baa1ce14f866286');
COMMIT;

BEGIN;
CREATE TABLE password_reset_tokens (
    user_id BIGINT PRIMARY KEY REFERENCES users (id) ON DELETE CASCADE,
    token_hash VARCHAR(64) NOT NULL UNIQUE,
    requested_at TIMESTAMPTZ NOT NULL,
    expires_at TIMESTAMPTZ NOT NULL
);
INSERT INTO schema_migrations (version, checksum) VALUES ('05-create-password-reset-tokens.sql', '2ad91d0380cfb47a3224456e382064b548e66f3c949dc906f526d6565f5a0ee5');
COMMIT;

BEGIN;
ALTER TABLE projects
    ADD COLUMN start_date DATE,
    ADD COLUMN due_date DATE,
    ADD COLUMN manager_id BIGINT REFERENCES users (id) ON DELETE SET NULL,
    ADD CONSTRAINT project_dates_in_order CHECK (start_date <= due_date);

CREATE TABLE project_stages (
    project_id BIGINT NOT NULL REFERENCES projects (id) ON DELETE CASCADE,
    position SMALLINT NOT NULL CHECK (position BETWEEN 1 AND 4),
    name VARCHAR(80) NOT NULL CHECK (length(trim(name)) > 0),
    PRIMARY KEY (project_id, position)
);

INSERT INTO project_stages (project_id, position, name)
SELECT projects.id, stage.position, stage.name
FROM projects
CROSS JOIN (VALUES (1, 'Planowanie'), (2, 'Realizacja'), (3, 'Weryfikacja'), (4, 'Wdrożenie'))
    AS stage(position, name);

CREATE TABLE project_members (
    project_id BIGINT NOT NULL REFERENCES projects (id) ON DELETE CASCADE,
    user_id BIGINT NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    PRIMARY KEY (project_id, user_id)
);

ALTER TABLE tasks
    ADD COLUMN stage SMALLINT,
    ADD COLUMN assignee_id BIGINT,
    ADD CONSTRAINT task_project_stage FOREIGN KEY (project_id, stage)
        REFERENCES project_stages (project_id, position),
    ADD CONSTRAINT task_project_assignee FOREIGN KEY (project_id, assignee_id)
        REFERENCES project_members (project_id, user_id) ON DELETE SET NULL (assignee_id);

UPDATE tasks SET stage = 1 WHERE project_id IS NOT NULL;

CREATE FUNCTION clear_detached_task_details() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF NEW.project_id IS NULL THEN
        NEW.stage := NULL;
        NEW.assignee_id := NULL;
    END IF;
    RETURN NEW;
END;
$$;

CREATE TRIGGER clear_detached_task_details
BEFORE UPDATE OF project_id ON tasks FOR EACH ROW EXECUTE FUNCTION clear_detached_task_details();

CREATE INDEX tasks_project_stage_idx ON tasks (project_id, stage);
CREATE INDEX tasks_project_assignee_idx ON tasks (project_id, assignee_id);
INSERT INTO schema_migrations (version, checksum) VALUES ('06-add-project-stages-and-team.sql', 'e93b1c851cb819eefd919984181c4493916b0bc86de96e4cac3797155c3acdc6');
COMMIT;

BEGIN;
WITH demo_project AS (
    SELECT id FROM projects
    WHERE title = 'Odświeżenie strony firmowej'
      AND description = 'Nowa strona główna oraz aktualizacja treści i nawigacji.'
    ORDER BY id
    LIMIT 1
)
INSERT INTO tasks (project_id, stage, title, status, due_date)
SELECT demo_project.id, example.stage, example.title, example.status, CURRENT_DATE + example.days
FROM demo_project
CROSS JOIN (VALUES
    (1, 'Ustalenie celów i zakresu projektu', 'done', -6),
    (1, 'Inwentaryzacja treści do przeniesienia', 'pending', 4),
    (2, 'Zbudowanie sekcji głównej strony', 'active', 3),
    (2, 'Wdrożenie menu mobilnego', 'active', 4),
    (2, 'Podłączenie formularza kontaktowego', 'pending', 6),
    (2, 'Optymalizacja zdjęć na stronie', 'pending', 8),
    (2, 'Przygotowanie wspólnych stylów', 'done', -2),
    (2, 'Konfiguracja środowiska podglądu', 'done', -4)
) AS example(stage, title, status, days)
JOIN project_stages ON project_stages.project_id = demo_project.id AND project_stages.position = example.stage;
INSERT INTO schema_migrations (version, checksum) VALUES ('07-seed-kanban-tasks.sql', '7ad45d710f3ddc368cac1274bda42ac1b8fc9ae1ae2b0d9bd6c70a6b79e66736');
COMMIT;

BEGIN;
CREATE TABLE time_entries (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    worked_on DATE NOT NULL,
    minutes SMALLINT NOT NULL CHECK (minutes BETWEEN 1 AND 1440),
    description VARCHAR(2000) NOT NULL CHECK (length(btrim(description)) > 0)
);

CREATE INDEX time_entries_user_date_idx ON time_entries (user_id, worked_on DESC, id DESC);
INSERT INTO schema_migrations (version, checksum) VALUES ('08-create-time-entries.sql', '8c558169d5b2ec2b73e778d8f2c49f4ab6231706a521a88d9a55e8ebae2d0f1c');
COMMIT;

BEGIN;
CREATE TABLE announcements (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    author_id BIGINT REFERENCES users (id) ON DELETE SET NULL,
    title VARCHAR(120) NOT NULL CHECK (length(btrim(title)) > 0),
    message VARCHAR(2000) NOT NULL CHECK (length(btrim(message)) > 0),
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);
INSERT INTO schema_migrations (version, checksum) VALUES ('09-create-announcements.sql', 'b936f40b5f13651295786e5ba3ff799f306240addc831ba2522050465ddfb732');
COMMIT;

BEGIN;
CREATE SEQUENCE project_code_seq AS integer MINVALUE 100000 MAXVALUE 999999;

ALTER TABLE projects
    ADD COLUMN code INTEGER NOT NULL DEFAULT nextval('project_code_seq'),
    ADD COLUMN client VARCHAR(150),
    ADD COLUMN priority VARCHAR(12) NOT NULL DEFAULT 'normal',
    ADD CONSTRAINT projects_code_unique UNIQUE (code),
    ADD CONSTRAINT projects_code_range CHECK (code BETWEEN 100000 AND 999999),
    ADD CONSTRAINT projects_priority_check CHECK (priority IN ('low', 'normal', 'high'));

ALTER SEQUENCE project_code_seq OWNED BY projects.code;

ALTER TABLE project_stages
    DROP CONSTRAINT project_stages_position_check,
    ADD CONSTRAINT project_stages_position_check CHECK (position BETWEEN 1 AND 10),
    ADD COLUMN due_date DATE;

INSERT INTO project_stages (project_id, position, name)
SELECT id, 5, 'Odbiór' FROM projects;

ALTER TABLE tasks
    DROP CONSTRAINT tasks_status_check,
    ADD CONSTRAINT tasks_status_check CHECK (status IN ('pending', 'active', 'review', 'blocked', 'done'));
INSERT INTO schema_migrations (version, checksum) VALUES ('10-expand-project-planning.sql', '0c312717c9e659779cbdc413a0877357b47d9aa7265467199bd0bad32d5c1721');
COMMIT;

BEGIN;
DELETE FROM tasks
WHERE created_at IN (
    SELECT executed_at
    FROM schema_migrations
    WHERE version IN ('04-seed-example-projects-and-tasks.sql', '07-seed-kanban-tasks.sql')
);

DELETE FROM projects
WHERE created_at = (
    SELECT executed_at
    FROM schema_migrations
    WHERE version = '04-seed-example-projects-and-tasks.sql'
)
  AND updated_at = created_at
  AND NOT EXISTS (SELECT 1 FROM tasks WHERE tasks.project_id = projects.id)
  AND NOT EXISTS (SELECT 1 FROM project_members WHERE project_members.project_id = projects.id);
INSERT INTO schema_migrations (version, checksum) VALUES ('11-remove-demo-data.sql', '25fc75373d4183457b59b2314740bae8bea9138a0679d136ad458842128d984d');
COMMIT;

BEGIN;
ALTER TABLE users
    ADD COLUMN display_name VARCHAR(80),
    ADD COLUMN notify_tasks BOOLEAN NOT NULL DEFAULT TRUE,
    ADD COLUMN notify_deadlines BOOLEAN NOT NULL DEFAULT TRUE,
    ADD COLUMN notify_announcements BOOLEAN NOT NULL DEFAULT TRUE;
INSERT INTO schema_migrations (version, checksum) VALUES ('12-add-account-settings.sql', '1cab8cf054589da3dbde9a7fa3c98b8d47ae279a39e129922593cad5dc64db0e');
COMMIT;

BEGIN;
ALTER TABLE projects
    ALTER COLUMN code DROP DEFAULT,
    DROP CONSTRAINT projects_code_range,
    ADD CONSTRAINT projects_code_range CHECK (code BETWEEN 1 AND 999999);

DROP SEQUENCE project_code_seq;
INSERT INTO schema_migrations (version, checksum) VALUES ('13-allow-editable-project-codes.sql', 'cad5361dae15d8b11099666013605106e1787eb7bf5783cdf664c1bae63348a4');
COMMIT;

BEGIN;
ALTER TABLE projects
    DROP CONSTRAINT projects_status_check,
    ADD CONSTRAINT projects_status_check CHECK (status IN ('planned', 'active', 'completed', 'cancelled'));
INSERT INTO schema_migrations (version, checksum) VALUES ('14-add-cancelled-project-status.sql', 'f461168a9ee58ef450d037059ce5b8465e4ad3a6cc0e07e521cd8f77feff65be');
COMMIT;

BEGIN;
ALTER TABLE time_entries ADD COLUMN task_id BIGINT REFERENCES tasks (id) ON DELETE SET NULL;

CREATE INDEX time_entries_task_idx ON time_entries (task_id) WHERE task_id IS NOT NULL;
INSERT INTO schema_migrations (version, checksum) VALUES ('15-link-time-entries-to-tasks.sql', '093c89014815ff8ef1826098dc1afe9997862dc81a2f252b293c216f9f180b76');
COMMIT;

BEGIN;
ALTER TABLE tasks
    ADD COLUMN description VARCHAR(4000),
    ADD COLUMN start_date DATE,
    ADD COLUMN estimate_hours NUMERIC(6, 2),
    ADD COLUMN priority VARCHAR(12) NOT NULL DEFAULT 'normal',
    ADD CONSTRAINT tasks_dates_in_order CHECK (start_date <= due_date),
    ADD CONSTRAINT tasks_estimate_positive CHECK (estimate_hours > 0 AND estimate_hours <= 9999.99),
    ADD CONSTRAINT tasks_priority_check CHECK (priority IN ('low', 'normal', 'high')),
    ADD CONSTRAINT tasks_id_project_unique UNIQUE (id, project_id);

CREATE TABLE task_assignees (
    task_id BIGINT NOT NULL,
    project_id BIGINT NOT NULL,
    user_id BIGINT NOT NULL,
    PRIMARY KEY (task_id, user_id),
    FOREIGN KEY (task_id, project_id) REFERENCES tasks (id, project_id) ON DELETE CASCADE,
    FOREIGN KEY (project_id, user_id) REFERENCES project_members (project_id, user_id) ON DELETE CASCADE
);

CREATE INDEX task_assignees_user_task_idx ON task_assignees (user_id, task_id);
CREATE INDEX task_assignees_project_user_idx ON task_assignees (project_id, user_id);

INSERT INTO task_assignees (task_id, project_id, user_id)
SELECT id, project_id, assignee_id FROM tasks WHERE assignee_id IS NOT NULL AND project_id IS NOT NULL;

CREATE OR REPLACE FUNCTION clear_detached_task_details() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF NEW.project_id IS DISTINCT FROM OLD.project_id THEN
        DELETE FROM task_assignees WHERE task_id = OLD.id;
    END IF;
    IF NEW.project_id IS NULL THEN
        NEW.stage := NULL;
    END IF;
    RETURN NEW;
END;
$$;

ALTER TABLE tasks DROP COLUMN assignee_id;
INSERT INTO schema_migrations (version, checksum) VALUES ('16-expand-task-planning.sql', '2ccb5d6341a7a122dacf1ca87f8273bf809a86e4ed2343b08a2acffd7081a482');
COMMIT;

BEGIN;
ALTER TABLE announcements
    ADD COLUMN font VARCHAR(12) NOT NULL DEFAULT 'system' CHECK (font IN ('system', 'serif', 'mono')),
    ADD COLUMN formatting JSONB CHECK (jsonb_typeof(formatting) = 'array');
INSERT INTO schema_migrations (version, checksum) VALUES ('17-format-announcements.sql', '0e748ef5cc910bbd6124bc421c3394605e0a064b0569d5567ff639d2e447f755');
COMMIT;

BEGIN;
ALTER TABLE users
    ADD COLUMN role VARCHAR(12) NOT NULL DEFAULT 'USER',
    ADD CONSTRAINT users_role_check CHECK (role IN ('USER', 'ADMIN'));
INSERT INTO schema_migrations (version, checksum) VALUES ('18-add-user-roles.sql', '2cac960a57d911fbbb9b0f88741f32ae6fad58887183403b8d99697b59298566');
COMMIT;

DO $demo$
DECLARE
    admin_id BIGINT;
    manager_id BIGINT;
    member_id BIGINT;
    demo_project_id BIGINT;
    demo_task_id BIGINT;
    today DATE := (CURRENT_TIMESTAMP AT TIME ZONE 'Europe/Warsaw')::date;
BEGIN
    IF EXISTS (SELECT 1 FROM users WHERE email IN ('admin@projecthub.example', 'kierownik@projecthub.example', 'zespol@projecthub.example'))
        OR EXISTS (SELECT 1 FROM projects WHERE code = 99001) THEN
        RAISE EXCEPTION 'Dane demo już istnieją lub ich identyfikatory są zajęte. Użyj osobnej pustej bazy po migracjach.';
    END IF;

    INSERT INTO users (email, password_hash, display_name, role)
    VALUES ('admin@projecthub.example', '$2y$12$RH.1Kvny6Jt6ooh9SiQPTuTsS99wj8dt6oVcCxPSDhAoWO1YEpj6u', 'Anna Nowak', 'ADMIN')
    RETURNING id INTO admin_id;

    INSERT INTO users (email, password_hash, display_name)
    VALUES ('kierownik@projecthub.example', '$2y$12$pFCK51Tbp6y4BFdxI3CjHOeVU.RIRPm289VHssoomsnDLUzdH3Yd2', 'Michał Kowalski')
    RETURNING id INTO manager_id;

    INSERT INTO users (email, password_hash, display_name)
    VALUES ('zespol@projecthub.example', '$2y$12$ZggrJ6OjLlKaoi20lgI32umH6S1QppT.un0DbJuukP/LFAdVbmydK', 'Ola Zielińska')
    RETURNING id INTO member_id;

    INSERT INTO projects (code, title, description, status, start_date, due_date, manager_id, client, priority)
    VALUES (99001, 'Portal zgłoszeń dla biblioteki', 'Jedno miejsce do przyjmowania zgłoszeń, ustalania priorytetów i informowania czytelników o postępie.', 'active', today - 10, today + 20, manager_id, 'Biblioteka Nad Rzeką', 'high')
    RETURNING id INTO demo_project_id;

    INSERT INTO project_members (project_id, user_id)
    VALUES (demo_project_id, manager_id), (demo_project_id, member_id);

    INSERT INTO project_stages (project_id, position, name, due_date)
    VALUES (demo_project_id, 1, 'Planowanie', today - 3),
           (demo_project_id, 2, 'Realizacja', today + 6),
           (demo_project_id, 3, 'Weryfikacja', today + 10),
           (demo_project_id, 4, 'Wdrożenie', today + 15),
           (demo_project_id, 5, 'Odbiór', today + 20);

    INSERT INTO tasks (project_id, stage, title, status, start_date, due_date, description, estimate_hours, priority)
    VALUES (demo_project_id, 2, 'Formularz zgłoszenia', 'active', today - 2, today, 'Przygotuj formularz z wyborem tematu, opisem i potwierdzeniem wysłania.', 6, 'high')
    RETURNING id INTO demo_task_id;

    INSERT INTO task_assignees (task_id, project_id, user_id)
    VALUES (demo_task_id, demo_project_id, member_id), (demo_task_id, demo_project_id, manager_id);

    INSERT INTO tasks (project_id, stage, title, status, start_date, due_date, description, estimate_hours, priority)
    VALUES (demo_project_id, 1, 'Ustalenie zakresu portalu', 'done', today - 9, today - 3, 'Uzgodniono zakres zgłoszeń i osoby odpowiedzialne.', 3, 'normal'),
           (demo_project_id, 2, 'Wiadomość po przyjęciu zgłoszenia', 'pending', today, today + 2, 'Przygotuj treść potwierdzenia dla czytelnika.', 2, 'normal'),
           (demo_project_id, 2, 'Opis kategorii zgłoszeń', 'review', today - 3, today + 1, 'Sprawdź, czy nazwy kategorii są zrozumiałe.', 2, 'normal'),
           (demo_project_id, 2, 'Import listy placówek', 'blocked', today - 3, today + 3, 'Czekamy na aktualny wykaz placówek.', 4, 'low'),
           (demo_project_id, 2, 'Układ strony zgłoszeń', 'done', today - 5, today - 1, 'Zatwierdzono układ strony na desktop i telefon.', 3, 'normal');

    INSERT INTO time_entries (user_id, worked_on, minutes, description, task_id)
    VALUES (member_id, today - 1, 90, 'Przygotowanie pól formularza', demo_task_id),
           (member_id, today, 45, 'Walidacja i komunikaty błędów', demo_task_id),
           (manager_id, today, 30, 'Przegląd formularza', demo_task_id);

    INSERT INTO announcements (author_id, title, message)
    VALUES (admin_id, 'Przegląd portalu biblioteki', 'W tym tygodniu sprawdzamy formularz zgłoszenia oraz wiadomość wysyłaną po jego przyjęciu.'),
           (manager_id, 'Aktualizacja harmonogramu', 'Termin weryfikacji jest widoczny w szczegółach projektu.');
END;
$demo$;
