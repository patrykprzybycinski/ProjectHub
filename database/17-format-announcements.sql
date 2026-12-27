ALTER TABLE announcements
    ADD COLUMN font VARCHAR(12) NOT NULL DEFAULT 'system' CHECK (font IN ('system', 'serif', 'mono')),
    ADD COLUMN formatting JSONB CHECK (jsonb_typeof(formatting) = 'array');
