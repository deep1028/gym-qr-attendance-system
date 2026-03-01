-- Add an index to make (member_id, created_at) queries fast and reliable
-- Run this once (e.g., via phpMyAdmin or mysql CLI)

ALTER TABLE attendance
  ADD INDEX IF NOT EXISTS idx_att_member_created_at (member_id, created_at);

-- Optional: ensure created_at has DEFAULT CURRENT_TIMESTAMP if missing
-- ALTER TABLE attendance
--   MODIFY created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;
