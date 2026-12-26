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
