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
