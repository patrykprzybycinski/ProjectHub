CREATE TABLE time_entries (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    worked_on DATE NOT NULL,
    minutes SMALLINT NOT NULL CHECK (minutes BETWEEN 1 AND 1440),
    description VARCHAR(2000) NOT NULL CHECK (length(btrim(description)) > 0)
);

CREATE INDEX time_entries_user_date_idx ON time_entries (user_id, worked_on DESC, id DESC);
