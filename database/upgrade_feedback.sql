-- Run once on databases created before assignment history and status timestamps.
USE student_feedback;
ALTER TABLE course_assignments ADD COLUMN is_active BOOLEAN NOT NULL DEFAULT TRUE;
ALTER TABLE feedback ADD COLUMN status_updated_at DATETIME NULL;
