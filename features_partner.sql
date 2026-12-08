-- =====================================================================
-- PeriodTracker — feature update: unique user IDs, partner pairing
-- (with consent), notifications, and community likes.
-- Run ONCE on an existing database. Safe to re-run.
--   phpMyAdmin -> cse370_project -> Import -> this file
--   or:  mysql -u root cse370_project < features_partner.sql
-- =====================================================================
USE cse370_project;

-- ---------------------------------------------------------------------
-- 1) Unique, shareable ID for every user (partners pair using this).
--    Older MySQL/MariaDB has no "ADD COLUMN IF NOT EXISTS", so we guard
--    it with a tiny stored procedure that checks information_schema.
-- ---------------------------------------------------------------------
DROP PROCEDURE IF EXISTS pt_add_unique_code;
DELIMITER //
CREATE PROCEDURE pt_add_unique_code()
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'users'
      AND COLUMN_NAME = 'unique_code'
  ) THEN
    ALTER TABLE users
      ADD COLUMN unique_code VARCHAR(12) NULL UNIQUE AFTER email;
  END IF;
END //
DELIMITER ;
CALL pt_add_unique_code();
DROP PROCEDURE pt_add_unique_code;

-- Backfill any user still missing a code:  PT-XXXX  (hex of the id)
UPDATE users
   SET unique_code = CONCAT('PT-', UPPER(LPAD(HEX(user_id), 4, '0')))
 WHERE unique_code IS NULL OR unique_code = '';

-- ---------------------------------------------------------------------
-- 2) Partner <-> patient pairing, many-to-many, consent-gated.
--    status = pending until the patient approves; a partner can only
--    see a patient's period calendar once status = 'approved'.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS partner_links (
  link_id      INT AUTO_INCREMENT PRIMARY KEY,
  partner_id   INT NOT NULL,
  patient_id   INT NOT NULL,
  status       ENUM('pending','approved','declined') NOT NULL DEFAULT 'pending',
  created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  responded_at TIMESTAMP NULL,
  UNIQUE KEY uq_pair (partner_id, patient_id),
  FOREIGN KEY (partner_id) REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY (patient_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
-- 3) In-app notifications (used for pairing requests / responses,
--    and reusable for anything else later).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS notifications (
  notif_id   INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT NOT NULL,             -- recipient
  actor_id   INT NULL,                 -- who triggered it
  type       VARCHAR(40) NOT NULL,     -- pair_request | pair_approved | pair_declined | info
  message    VARCHAR(255) NOT NULL,
  ref_id     INT NULL,                 -- e.g. partner_links.link_id
  is_read    TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id)  REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY (actor_id) REFERENCES users(user_id) ON DELETE SET NULL
);

-- ---------------------------------------------------------------------
-- 4) Community post likes (present on some installs already).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS community_likes (
  post_id    INT NOT NULL,
  user_id    INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (post_id, user_id),
  FOREIGN KEY (post_id) REFERENCES community_posts(post_id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
-- 5) Carry over any pre-existing partner links (old single-patient model)
--    into the new consent table as already-approved connections.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO partner_links (partner_id, patient_id, status, responded_at)
SELECT p.partner_id, p.linked_patient_id, 'approved', NOW()
FROM partner p
WHERE p.linked_patient_id IS NOT NULL;

SELECT 'Partner-pairing, notifications, unique codes & likes ready.' AS status;
