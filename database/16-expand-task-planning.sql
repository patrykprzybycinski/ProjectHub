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
