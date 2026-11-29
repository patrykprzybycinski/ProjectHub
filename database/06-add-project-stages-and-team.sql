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
