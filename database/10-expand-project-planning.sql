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
