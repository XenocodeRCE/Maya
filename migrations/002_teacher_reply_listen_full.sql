-- Teacher reply to student comment
ALTER TABLE corrections ADD COLUMN teacher_reply TEXT;
ALTER TABLE corrections ADD COLUMN teacher_replied_at TEXT;

-- Track whether student listened to the full audio
ALTER TABLE listen_events ADD COLUMN listened_full INTEGER NOT NULL DEFAULT 0;
ALTER TABLE listen_events ADD COLUMN listened_full_at TEXT;
