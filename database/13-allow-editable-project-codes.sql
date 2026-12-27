ALTER TABLE projects
    ALTER COLUMN code DROP DEFAULT,
    DROP CONSTRAINT projects_code_range,
    ADD CONSTRAINT projects_code_range CHECK (code BETWEEN 1 AND 999999);

DROP SEQUENCE project_code_seq;
