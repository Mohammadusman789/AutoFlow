-- For an EXISTING autoflow database (XAMPP's MariaDB). Select `autoflow` in phpMyAdmin, open the SQL tab, paste, Go.
-- Skip this file if you re-import the new autoflow.sql instead.
USE autoflow;
ALTER TABLE users
  ADD COLUMN IF NOT EXISTS security_question TINYINT NULL AFTER mechanic_id,
  ADD COLUMN IF NOT EXISTS security_answer VARCHAR(255) NULL AFTER security_question,
  ADD COLUMN IF NOT EXISTS sq_fails TINYINT NOT NULL DEFAULT 0 AFTER security_answer,
  ADD COLUMN IF NOT EXISTS sq_locked_until DATETIME NULL AFTER sq_fails;
-- Demo question for every user: "first school?" answer: quetta
UPDATE users SET security_question = 1, security_answer = '$6$autoflowsalt1234$xUzoizIJw.QC8CfHEHfokUl/cH0LmS7vkYzncABVuMwdl9b4/ix93xo4Td8xFJAyvb529STJRA2IOZsAeGfcn/' WHERE security_question IS NULL;
