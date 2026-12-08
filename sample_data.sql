-- =====================================================================
-- PeriodTracker — sample/demo data for testing
-- Import AFTER project_group10.sql (into the cse370_project database).
--
-- Demo logins (password for all three is:  Password1 ):
--   user     ->  sunayna@demo.test   / Password1     (rich data)
--   user     ->  maya@demo.test      / Password1     (community)
--   partner  ->  alex@demo.test      / Password1     (sees Sunayna's calendar)
--
-- Safe to re-run: it clears the three demo accounts first.
-- =====================================================================
USE cse370_project;
SET NAMES utf8mb4;

-- ---- clean any previous demo data (FKs cascade the child rows) ----
-- remove demo cycles first (cycles has no FK to users), then the demo users
DELETE c FROM cycles c JOIN users u ON c.patient_id = u.user_id
  WHERE u.email IN ('sunayna@demo.test','maya@demo.test','alex@demo.test');
DELETE FROM users
  WHERE email IN ('sunayna@demo.test','maya@demo.test','alex@demo.test','admin@demo.test')
     OR user_name IN ('sunayna_demo','maya_demo','alex_demo','admin_demo');

-- ============================ USERS ============================
INSERT INTO users (user_name, full_name, email, password, gender, role) VALUES
('sunayna_demo', 'Sunayna Haque', 'sunayna@demo.test', '$2y$10$7jeJgyddEUd42pJ88KOtzezw.pIY/EQCGL3pp7c2IkPdJw0WgOMaq', 'female', 'user');
SET @sunayna = LAST_INSERT_ID();

INSERT INTO users (user_name, full_name, email, password, gender, role) VALUES
('maya_demo', 'Maya Rahman', 'maya@demo.test', '$2y$10$7jeJgyddEUd42pJ88KOtzezw.pIY/EQCGL3pp7c2IkPdJw0WgOMaq', 'female', 'user');
SET @maya = LAST_INSERT_ID();

INSERT INTO users (user_name, full_name, email, password, gender, role) VALUES
('alex_demo', 'Alex Karim', 'alex@demo.test', '$2y$10$7jeJgyddEUd42pJ88KOtzezw.pIY/EQCGL3pp7c2IkPdJw0WgOMaq', 'male', 'partner');
SET @alex = LAST_INSERT_ID();

INSERT INTO users (user_name, full_name, email, password, gender, role) VALUES
('admin_demo', 'Site Admin', 'admin@demo.test', '$2y$10$7jeJgyddEUd42pJ88KOtzezw.pIY/EQCGL3pp7c2IkPdJw0WgOMaq', 'other', 'admin');
SET @admin = LAST_INSERT_ID();

UPDATE users SET avatar='e:🦊' WHERE user_id=@sunayna;
UPDATE users SET avatar='e:🐰' WHERE user_id=@maya;
UPDATE users SET unique_code=CONCAT('PT-',UPPER(LPAD(HEX(user_id),4,'0'))) WHERE unique_code IS NULL;

-- ==================== PATIENT / PARTNER ========================
INSERT INTO patient (patient_id, medical_notes) VALUES
(@sunayna, 'Generally regular cycle, occasional cramps.'),
(@maya, NULL);

INSERT INTO partner (partner_id, relationship_status, linked_patient_id) VALUES
(@alex, 'Spouse', @sunayna);

-- =========================== CYCLES ============================
-- (cycle_length / prediction_date / ovulation_date filled so it works
--  even on strict-mode hosts; the app itself recomputes these.)
INSERT INTO cycles (patient_id, start_date, end_date, cycle_length, prediction_date, ovulation_date) VALUES
(@sunayna, '2026-05-03', '2026-05-08', 28, '2026-05-31', '2026-05-17'),
(@sunayna, '2026-05-31', '2026-06-05', 29, '2026-06-29', '2026-06-14'),
(@sunayna, '2026-06-29', '2026-07-04', 28, '2026-07-27', '2026-07-13'),
(@maya,    '2026-06-10', '2026-06-15', 27, '2026-07-07', '2026-06-24'),
(@maya,    '2026-07-07', '2026-07-12', 27, '2026-08-03', '2026-07-21');

-- ========================== SYMPTOMS ===========================
INSERT IGNORE INTO symptoms (symptom_name) VALUES
('Cramps'), ('Headache'), ('Fatigue'), ('Bloating'), ('Mood swings'), ('Back pain');

INSERT INTO symptom_log (patient_id, date, symptom_id, severity_level, notes) VALUES
(@sunayna, '2026-07-02', (SELECT symptom_id FROM symptoms WHERE symptom_name='Cramps'      LIMIT 1), 3, 'Mild in the evening, eased with a warm compress'),
(@sunayna, '2026-07-02', (SELECT symptom_id FROM symptoms WHERE symptom_name='Fatigue'     LIMIT 1), 4, 'Napped in the afternoon'),
(@sunayna, '2026-07-03', (SELECT symptom_id FROM symptoms WHERE symptom_name='Headache'    LIMIT 1), 2, 'Morning only'),
(@sunayna, '2026-07-03', (SELECT symptom_id FROM symptoms WHERE symptom_name='Bloating'    LIMIT 1), 3, ''),
(@sunayna, '2026-07-13', (SELECT symptom_id FROM symptoms WHERE symptom_name='Mood swings' LIMIT 1), 2, 'Around ovulation'),
(@sunayna, '2026-07-25', (SELECT symptom_id FROM symptoms WHERE symptom_name='Back pain'   LIMIT 1), 3, 'Lower back, before period');

-- ========================== ACTIVITY ===========================
INSERT INTO activity_log (patient_id, date, activity_description, mood_description, productivity_score) VALUES
(@sunayna, '2026-07-02', 'Study, Leisure',        'Tired, Neutral', 5),
(@sunayna, '2026-07-05', 'Exercise, Meditation',  'Happy',          8),
(@sunayna, '2026-07-13', 'Work',                  'Excited',        9),
(@sunayna, '2026-07-20', 'Exercise, Work',        'Neutral',        7),
(@sunayna, '2026-07-25', 'Leisure',               'Anxious, Tired', 4);

-- ========================== REMINDERS ==========================
-- one already-due (pops a toast on the dashboard) + two upcoming
INSERT INTO reminders (patient_id, type, date_time, is_sent) VALUES
(@sunayna, 'Hydration check',       '2026-07-26 08:00:00', 0),
(@sunayna, 'Take iron supplement',  '2026-07-28 21:00:00', 0),
(@sunayna, 'Yoga session',          '2026-07-30 07:30:00', 0);

-- ========================= COMMUNITY ===========================
INSERT INTO community_posts (user_id, content, anonymous_flag) VALUES
(@sunayna, 'A warm water bottle on my lower belly is the only thing that helps my cramps. What works for you? 💜', 0);
SET @post1 = LAST_INSERT_ID();

INSERT INTO community_posts (user_id, content, anonymous_flag) VALUES
(@maya, 'Feeling really low the week before my period. Reminding myself it passes. Sending love to everyone here.', 1);
SET @post2 = LAST_INSERT_ID();

INSERT INTO community_comments (post_id, user_id, content, anonymous_flag) VALUES
(@post1, @maya,    'Magnesium before bed helped me a lot!', 0),
(@post1, @sunayna, 'Oh I will try that, thank you 🙏', 0),
(@post2, @sunayna, 'You are not alone — it does pass. 🫂', 1);

-- ==================== SUPPORT CONNECTION =======================
INSERT IGNORE INTO patient_support_contacts (patient_id, psychiatrist_id) VALUES
(@sunayna, 1),
(@sunayna, 9);

-- ========================= FEEDBACK ===========================
INSERT INTO feedback (user_id, type, rating, message) VALUES
(@sunayna,'review',5,'Love the cycle insights and the Together section — finally an app that gets me!'),
(@maya,'review',4,'Beautiful design and dark mode. Would love more language options.'),
(@sunayna,'review',5,'The wellness score keeps me motivated to log every day.');
INSERT INTO feedback (user_id, type, category, message) VALUES
(@maya,'problem','Login','Sometimes it logs me out too quickly.'),
(@sunayna,'problem','Login','Had trouble logging in on my phone browser.'),
(@maya,'problem','Login','Login button was slow to respond once.'),
(@sunayna,'problem','Performance','Calendar took a moment to load on older phone.'),
(@maya,'problem','UI/Design','Wish the buttons were a little less bright.'),
(@sunayna,'problem','Notifications','Reminder popped a little late.');


-- ==================== DOCTOR CONNECTIONS + REVIEWS ============
SET @d1 = (SELECT id FROM psychiatrists WHERE name='Dr. Farhana Islam');
SET @d2 = (SELECT id FROM psychiatrists WHERE name='Dr. Nadia Sultana');
INSERT IGNORE INTO patient_support_contacts (patient_id, psychiatrist_id) VALUES (@sunayna,@d1),(@maya,@d1),(@sunayna,@d2),(@maya,@d2);
INSERT INTO doctor_reviews (doctor_id, user_id, rating, comment) VALUES
(@d1,@sunayna,5,'Dr. Farhana explained my cycle so clearly and my cramps are finally manageable.'),
(@d1,@maya,4,'Kind and patient. Helped me understand PCOS.'),
(@d2,@sunayna,5,'Sorted out my hormonal issues — energy is so much better now.');

SELECT 'Demo data loaded. Users pw: Password1  |  admin: admin@demo.test' AS status;
