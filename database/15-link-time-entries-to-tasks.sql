ALTER TABLE time_entries ADD COLUMN task_id BIGINT REFERENCES tasks (id) ON DELETE SET NULL;

CREATE INDEX time_entries_task_idx ON time_entries (task_id) WHERE task_id IS NOT NULL;
