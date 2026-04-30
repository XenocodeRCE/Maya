-- =============================================================================
-- Migration 001 : Schéma initial de Maya
-- =============================================================================

-- ---------------------------------------------------------------------------
-- TEACHERS
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS teachers (
    id                   TEXT PRIMARY KEY,
    email                TEXT NOT NULL UNIQUE,
    password_hash        TEXT NOT NULL,
    display_name         TEXT NOT NULL,
    subject              TEXT,
    avatar_url           TEXT,
    is_verified          INTEGER NOT NULL DEFAULT 0,
    -- Périodes scolaires pour les stats
    period_type          TEXT NOT NULL DEFAULT 'trimester', -- 'trimester' | 'semester'
    period_dates         TEXT,                              -- JSON: {t1End:"11-30", t2End:"03-15", t3End:"06-30"}
    -- Personnalité IA pour les évaluations
    ai_personality_type  TEXT NOT NULL DEFAULT 'explanatory', -- 'kind'|'critical'|'explanatory'|'custom'
    ai_personality_prompt TEXT,
    created_at           TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now')),
    updated_at           TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now'))
);

-- Pending registrations (email verification)
CREATE TABLE IF NOT EXISTS pending_teachers (
    code          TEXT PRIMARY KEY,   -- Code de vérification à 5 caractères
    email         TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    display_name  TEXT NOT NULL,
    created_at    TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now')),
    expires_at    TEXT NOT NULL        -- +24h
);
CREATE INDEX IF NOT EXISTS idx_pending_teachers_expires ON pending_teachers (expires_at);

-- ---------------------------------------------------------------------------
-- STUDENTS
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS students (
    id           TEXT PRIMARY KEY,
    display_name TEXT NOT NULL,
    teacher_id   TEXT NOT NULL,
    created_at   TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now')),
    updated_at   TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now')),
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_students_teacher ON students (teacher_id);

-- ---------------------------------------------------------------------------
-- GROUPS (classes)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS groups (
    id           TEXT PRIMARY KEY,
    name         TEXT NOT NULL,
    description  TEXT,
    school_year  TEXT NOT NULL,     -- Ex: '2025-2026'
    level        TEXT,              -- '6eme'|'5eme'|'4eme'|'3eme'|'2nde'|'1ere'|'terminale'|'other'
    custom_level TEXT,
    teacher_id   TEXT NOT NULL,
    is_archived  INTEGER NOT NULL DEFAULT 0,
    created_at   TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now')),
    updated_at   TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now')),
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_groups_teacher ON groups (teacher_id);

CREATE TABLE IF NOT EXISTS group_members (
    id         TEXT PRIMARY KEY,
    group_id   TEXT NOT NULL,
    student_id TEXT NOT NULL,
    joined_at  TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now')),
    FOREIGN KEY (group_id)   REFERENCES groups(id)   ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    UNIQUE (group_id, student_id)
);

-- ---------------------------------------------------------------------------
-- ASSIGNMENT TEMPLATES
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS assignment_templates (
    id                       TEXT PRIMARY KEY,
    title                    TEXT NOT NULL,
    description              TEXT,
    level                    TEXT,
    custom_level             TEXT,
    subject                  TEXT,
    teacher_id               TEXT NOT NULL,
    is_archived              INTEGER NOT NULL DEFAULT 0,
    criteria_evaluation_mode TEXT NOT NULL DEFAULT 'numerical', -- 'numerical'|'competency'
    criteria_max_points      INTEGER NOT NULL DEFAULT 5,
    global_evaluation_mode   TEXT NOT NULL DEFAULT 'numerical',
    global_max_points        INTEGER NOT NULL DEFAULT 20,
    allow_feedback           INTEGER NOT NULL DEFAULT 1,
    allow_download           INTEGER NOT NULL DEFAULT 0,
    created_at               TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now')),
    updated_at               TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now')),
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS template_criteria (
    id          TEXT PRIMARY KEY,
    name        TEXT NOT NULL,
    description TEXT,
    max_points  INTEGER NOT NULL DEFAULT 10,
    sort_order  INTEGER NOT NULL DEFAULT 0,
    color       TEXT,
    template_id TEXT NOT NULL,
    created_at  TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now')),
    updated_at  TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now')),
    FOREIGN KEY (template_id) REFERENCES assignment_templates(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------------
-- ASSIGNMENTS (devoirs)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS assignments (
    id                       TEXT PRIMARY KEY,
    title                    TEXT NOT NULL,
    description              TEXT,
    level                    TEXT,
    custom_level             TEXT,
    subject                  TEXT,
    teacher_id               TEXT NOT NULL,
    group_id                 TEXT,
    due_date                 TEXT,
    template_id              TEXT,
    is_archived              INTEGER NOT NULL DEFAULT 0,
    -- Evaluation settings
    criteria_evaluation_mode TEXT NOT NULL DEFAULT 'numerical',
    criteria_max_points      INTEGER NOT NULL DEFAULT 5,
    global_evaluation_mode   TEXT NOT NULL DEFAULT 'numerical',
    global_max_points        INTEGER NOT NULL DEFAULT 20,
    coefficient              REAL NOT NULL DEFAULT 1,
    allow_feedback           INTEGER NOT NULL DEFAULT 1,
    allow_download           INTEGER NOT NULL DEFAULT 0,
    created_at               TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now')),
    updated_at               TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now')),
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
    FOREIGN KEY (group_id)   REFERENCES groups(id)   ON DELETE SET NULL
);
CREATE INDEX IF NOT EXISTS idx_assignments_teacher ON assignments (teacher_id);
CREATE INDEX IF NOT EXISTS idx_assignments_group   ON assignments (group_id);

CREATE TABLE IF NOT EXISTS assignment_groups (
    assignment_id TEXT NOT NULL,
    group_id      TEXT NOT NULL,
    PRIMARY KEY (assignment_id, group_id),
    FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE,
    FOREIGN KEY (group_id)      REFERENCES groups(id)      ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_assignment_groups_assignment ON assignment_groups (assignment_id);
CREATE INDEX IF NOT EXISTS idx_assignment_groups_group      ON assignment_groups (group_id);

CREATE TABLE IF NOT EXISTS criteria (
    id           TEXT PRIMARY KEY,
    name         TEXT NOT NULL,
    description  TEXT,
    max_points   INTEGER NOT NULL DEFAULT 10,
    sort_order   INTEGER NOT NULL DEFAULT 0,
    color        TEXT,
    assignment_id TEXT NOT NULL,
    created_at   TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now')),
    updated_at   TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now')),
    FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------------
-- CORRECTIONS
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS corrections (
    id                     TEXT PRIMARY KEY,
    status                 TEXT NOT NULL DEFAULT 'draft', -- draft|recording|processing|published|absent
    access_code            TEXT NOT NULL UNIQUE,

    -- Audio processing
    processing_status      TEXT,   -- pending|processing|completed|failed
    current_version        INTEGER NOT NULL DEFAULT 0,

    -- Transcription
    transcription          TEXT,
    transcription_status   TEXT NOT NULL DEFAULT 'pending',
    transcription_version  INTEGER,

    -- AI Analysis
    ai_suggested_grade     REAL,
    ai_suggested_comment   TEXT,
    analysis_status        TEXT NOT NULL DEFAULT 'pending',

    -- Final evaluation
    global_grade           REAL,
    global_competency_level TEXT,  -- 'not_acquired'|'in_progress'|'acquired'|'exceeds'
    global_comment         TEXT,

    -- Student feedback
    student_comment        TEXT,
    student_commented_at   TEXT,
    viewed_at              TEXT,
    teacher_read_comment   INTEGER NOT NULL DEFAULT 0,

    -- Foreign keys
    assignment_id  TEXT NOT NULL,
    student_id     TEXT NOT NULL,
    teacher_id     TEXT NOT NULL,

    created_at     TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now')),
    updated_at     TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now')),
    published_at   TEXT,

    FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id)    REFERENCES students(id)    ON DELETE CASCADE,
    FOREIGN KEY (teacher_id)    REFERENCES teachers(id)    ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_corrections_teacher    ON corrections (teacher_id);
CREATE INDEX IF NOT EXISTS idx_corrections_student    ON corrections (student_id);
CREATE INDEX IF NOT EXISTS idx_corrections_assignment ON corrections (assignment_id);

CREATE TABLE IF NOT EXISTS criterion_grades (
    id                   TEXT PRIMARY KEY,
    grade                REAL,
    competency_level     TEXT,
    comment              TEXT,
    ai_suggested_grade   REAL,
    ai_suggested_comment TEXT,
    correction_id        TEXT NOT NULL,
    criterion_id         TEXT NOT NULL,
    FOREIGN KEY (correction_id) REFERENCES corrections(id) ON DELETE CASCADE,
    FOREIGN KEY (criterion_id)  REFERENCES criteria(id)    ON DELETE CASCADE,
    UNIQUE (correction_id, criterion_id)
);

-- ---------------------------------------------------------------------------
-- AUDIO
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS audio_segments (
    id            TEXT PRIMARY KEY,
    source_url    TEXT NOT NULL,
    duration      REAL NOT NULL,
    peaks_url     TEXT,
    mime_type     TEXT NOT NULL DEFAULT 'audio/webm',
    name          TEXT,
    correction_id TEXT NOT NULL,
    created_at    TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now')),
    FOREIGN KEY (correction_id) REFERENCES corrections(id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_audio_segments_correction ON audio_segments (correction_id);

CREATE TABLE IF NOT EXISTS audio_timeline_items (
    id            TEXT PRIMARY KEY,
    sort_order    INTEGER NOT NULL,
    trim_start    REAL NOT NULL DEFAULT 0,
    trim_end      REAL,
    segment_id    TEXT NOT NULL,
    correction_id TEXT NOT NULL,
    created_at    TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now')),
    updated_at    TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now')),
    FOREIGN KEY (segment_id)    REFERENCES audio_segments(id) ON DELETE CASCADE,
    FOREIGN KEY (correction_id) REFERENCES corrections(id)    ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_timeline_correction ON audio_timeline_items (correction_id, sort_order);

CREATE TABLE IF NOT EXISTS audio_markers (
    id            TEXT PRIMARY KEY,
    time_pos      REAL NOT NULL,
    label         TEXT,
    marker_type   TEXT NOT NULL DEFAULT 'section', -- 'section'|'criterion'|'note'
    color         TEXT,
    correction_id TEXT NOT NULL,
    created_at    TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now')),
    updated_at    TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now')),
    FOREIGN KEY (correction_id) REFERENCES corrections(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS correction_history (
    id             TEXT PRIMARY KEY,
    version        INTEGER NOT NULL,
    action         TEXT NOT NULL,
    action_type    TEXT NOT NULL,
    state_snapshot TEXT NOT NULL, -- JSON
    delta          TEXT,          -- JSON (optional)
    correction_id  TEXT NOT NULL,
    created_by     TEXT,
    created_at     TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now')),
    FOREIGN KEY (correction_id) REFERENCES corrections(id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_correction_history ON correction_history (correction_id, version);

-- ---------------------------------------------------------------------------
-- BACKGROUND TASKS
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tasks (
    id             TEXT PRIMARY KEY,
    type           TEXT NOT NULL,   -- 'ai_analysis'|'audio_processing'|'batch_action'
    status         TEXT NOT NULL DEFAULT 'pending', -- pending|running|completed|failed|cancelled
    description    TEXT,
    error          TEXT,
    progress       INTEGER,         -- 0-100
    celery_task_id TEXT,
    correction_id  TEXT,
    teacher_id     TEXT NOT NULL,
    batch_options  TEXT,            -- JSON
    created_at     TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now')),
    started_at     TEXT,
    completed_at   TEXT,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_tasks_teacher_status ON tasks (teacher_id, status);

CREATE TABLE IF NOT EXISTS batch_task_items (
    id               TEXT PRIMARY KEY,
    task_id          TEXT NOT NULL,
    correction_id    TEXT NOT NULL,
    item_index       INTEGER NOT NULL,
    status           TEXT NOT NULL DEFAULT 'pending',
    do_optimize      INTEGER NOT NULL DEFAULT 0,
    do_transcribe    INTEGER NOT NULL DEFAULT 0,
    do_evaluate      INTEGER NOT NULL DEFAULT 0,
    do_publish       INTEGER NOT NULL DEFAULT 0,
    optimize_status  TEXT,
    transcribe_status TEXT,
    evaluate_status  TEXT,
    publish_status   TEXT,
    error            TEXT,
    started_at       TEXT,
    completed_at     TEXT,
    FOREIGN KEY (task_id)       REFERENCES tasks(id)       ON DELETE CASCADE,
    FOREIGN KEY (correction_id) REFERENCES corrections(id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_batch_items_task       ON batch_task_items (task_id);
CREATE INDEX IF NOT EXISTS idx_batch_items_correction ON batch_task_items (correction_id);

-- ---------------------------------------------------------------------------
-- LISTEN TRACKING (Phase 4)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS listen_events (
    id               TEXT PRIMARY KEY,
    correction_id    TEXT NOT NULL,
    listen_count     INTEGER NOT NULL DEFAULT 0,
    first_listened_at TEXT,
    last_listened_at  TEXT,
    reaction         TEXT,   -- emoji: 'understood'|'confused'|'noted'
    created_at       TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now')),
    updated_at       TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now')),
    FOREIGN KEY (correction_id) REFERENCES corrections(id) ON DELETE CASCADE,
    UNIQUE (correction_id)
);

-- ---------------------------------------------------------------------------
-- SCHEMA VERSION
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS schema_migrations (
    version    TEXT PRIMARY KEY,
    applied_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now'))
);
INSERT OR IGNORE INTO schema_migrations (version) VALUES ('001');
