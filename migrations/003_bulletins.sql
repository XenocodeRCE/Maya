-- =============================================================================
-- Migration 003 : Bulletins sauvegardés
-- =============================================================================

CREATE TABLE IF NOT EXISTS bulletins (
    id              TEXT PRIMARY KEY,
    group_id        TEXT NOT NULL,
    student_id      TEXT NOT NULL,
    teacher_id      TEXT NOT NULL,
    period          TEXT NOT NULL,          -- ex: 'Trimestre 1'
    from_date       TEXT NOT NULL,
    to_date         TEXT NOT NULL,
    appreciation    TEXT NOT NULL,          -- texte éditable
    generated_at    TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now')),
    updated_at      TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now')),
    FOREIGN KEY (group_id)   REFERENCES groups(id)   ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
    UNIQUE (group_id, student_id, period)   -- one bulletin per student per period
);
CREATE INDEX IF NOT EXISTS idx_bulletins_group   ON bulletins (group_id);
CREATE INDEX IF NOT EXISTS idx_bulletins_student ON bulletins (student_id);

-- Custom report-card prompt per teacher (stored in teachers table)
ALTER TABLE teachers ADD COLUMN bulletin_prompt TEXT;
