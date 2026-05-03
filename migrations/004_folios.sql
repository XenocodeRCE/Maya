-- ============================================================
-- 004_folios.sql  — Fiches de remédiation
-- ============================================================

-- Global + teacher-specific remediation sheets
CREATE TABLE IF NOT EXISTS folios (
    id         TEXT PRIMARY KEY,
    teacher_id TEXT,        -- NULL = global folio (visible to all teachers)
    code       TEXT,        -- 'A', 'B', … 'M'  (sort hint, nullable for custom)
    title      TEXT NOT NULL,
    content    TEXT NOT NULL,   -- Markdown
    keywords   TEXT NOT NULL DEFAULT '[]', -- JSON array of lowercase keyword strings
    sort_order INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now')),
    updated_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now')),
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_folios_teacher ON folios (teacher_id);

-- Folios attached to a correction (chosen by teacher, possibly from AI suggestion)
CREATE TABLE IF NOT EXISTS correction_folios (
    id            TEXT PRIMARY KEY,
    correction_id TEXT NOT NULL,
    folio_id      TEXT NOT NULL,
    added_at      TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now')),
    UNIQUE (correction_id, folio_id),
    FOREIGN KEY (correction_id) REFERENCES corrections(id) ON DELETE CASCADE,
    FOREIGN KEY (folio_id)      REFERENCES folios(id)      ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_correction_folios_correction ON correction_folios (correction_id);
