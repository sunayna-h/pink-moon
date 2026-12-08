-- =====================================================================
-- PeriodTracker — feature update: mood suggestions + social activities
-- Run this once on an existing database (safe to re-run).
--   phpMyAdmin -> cse370_project -> Import -> this file
-- =====================================================================
USE cse370_project;

-- Mood -> curated song / movie / book suggestions
CREATE TABLE IF NOT EXISTS mood_suggestions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  mood VARCHAR(30) NOT NULL,
  media_type ENUM('song','movie','book') NOT NULL,
  title VARCHAR(160) NOT NULL,
  creator VARCHAR(160),
  note VARCHAR(255)
);

-- Social activities people can start alone or do together
CREATE TABLE IF NOT EXISTS social_activities (
  activity_id INT AUTO_INCREMENT PRIMARY KEY,
  creator_id INT NOT NULL,
  title VARCHAR(160) NOT NULL,
  mood VARCHAR(30),
  category VARCHAR(40),
  visibility ENUM('solo','open') NOT NULL DEFAULT 'open',
  scheduled_for DATETIME NULL,
  notes VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (creator_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Who has joined which activity
CREATE TABLE IF NOT EXISTS activity_participants (
  activity_id INT NOT NULL,
  user_id INT NOT NULL,
  joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (activity_id, user_id),
  FOREIGN KEY (activity_id) REFERENCES social_activities(activity_id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Seed mood suggestions (only if empty)
INSERT INTO mood_suggestions (mood, media_type, title, creator, note)
SELECT * FROM (
  SELECT 'Happy'     AS mood,'song'  AS media_type,'Happy' AS title,'Pharrell Williams' AS creator,'Instant mood lift' AS note UNION ALL
  SELECT 'Happy','movie','Paddington 2','Paul King','Pure feel-good' UNION ALL
  SELECT 'Happy','book','The House in the Cerulean Sea','TJ Klune','Warm and hopeful' UNION ALL
  SELECT 'Calm','song','Weightless','Marconi Union','Scientifically soothing' UNION ALL
  SELECT 'Calm','movie','My Neighbor Totoro','Hayao Miyazaki','Gentle and cosy' UNION ALL
  SELECT 'Calm','book','The Alchemist','Paulo Coelho','Quiet inspiration' UNION ALL
  SELECT 'Sad','song','Fix You','Coldplay','Let it out' UNION ALL
  SELECT 'Sad','movie','Inside Out','Pixar','It is okay to feel' UNION ALL
  SELECT 'Sad','book','The Midnight Library','Matt Haig','Hopeful about second chances' UNION ALL
  SELECT 'Anxious','song','Breathe (2 AM)','Anna Nalick','Slow it down' UNION ALL
  SELECT 'Anxious','movie','Soul','Pixar','Finding your spark' UNION ALL
  SELECT 'Anxious','book','Reasons to Stay Alive','Matt Haig','Comfort for hard days' UNION ALL
  SELECT 'Energetic','song','Uptown Funk','Bruno Mars','Get moving' UNION ALL
  SELECT 'Energetic','movie','Baby Driver','Edgar Wright','High-octane fun' UNION ALL
  SELECT 'Energetic','book','Born to Run','Christopher McDougall','Move your body' UNION ALL
  SELECT 'Romantic','song','Perfect','Ed Sheeran','Soft and sweet' UNION ALL
  SELECT 'Romantic','movie','Pride & Prejudice','Joe Wright','Timeless romance' UNION ALL
  SELECT 'Romantic','book','Pride and Prejudice','Jane Austen','The original swoon' UNION ALL
  SELECT 'Focused','song','Time','Hans Zimmer','Deep-work soundtrack' UNION ALL
  SELECT 'Focused','movie','The Social Network','David Fincher','Momentum and drive' UNION ALL
  SELECT 'Focused','book','Deep Work','Cal Newport','Master concentration'
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM mood_suggestions);

SELECT 'Feature tables ready.' AS status;

-- Admin role + feedback (reviews & problem reports)
ALTER TABLE users MODIFY role ENUM('user','partner','admin') NOT NULL DEFAULT 'user';

CREATE TABLE IF NOT EXISTS feedback (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT,
  type ENUM('review','problem') NOT NULL,
  rating TINYINT NULL,
  category VARCHAR(40) NULL,
  message TEXT NOT NULL,
  status ENUM('open','resolved') NOT NULL DEFAULT 'open',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
);

-- Profile avatars
ALTER TABLE users ADD COLUMN IF NOT EXISTS avatar VARCHAR(255) NULL AFTER gender;

-- Mood-categorised e-books
ALTER TABLE books ADD COLUMN IF NOT EXISTS mood VARCHAR(30) NULL;

-- categorise comfort reads by mood
UPDATE books SET mood='Calm'    WHERE title LIKE '%Untroubled%' OR title LIKE '%Repose%' OR title LIKE '%Within You%' OR title LIKE '%Science of Being Well%';
UPDATE books SET mood='Anxious' WHERE title LIKE '%Mind and Body%' OR title LIKE '%Psychotherapy%' OR title LIKE '%Mental Healing%' OR title LIKE '%Hidden Power%';
UPDATE books SET mood='Focused' WHERE title LIKE '%Think%' OR title LIKE '%Thought%' OR title LIKE '%Efficiency%' OR title LIKE '%Self Help%';
UPDATE books SET mood='Sad'     WHERE title LIKE '%Discipline%' OR title LIKE '%Depression%';
UPDATE books SET mood='Happy'   WHERE title LIKE '%Facing the Flag%' OR title LIKE '%Moby%';
UPDATE books SET mood='Calm'    WHERE mood IS NULL;

-- Doctors directory: women's-health specialists + reviews
INSERT IGNORE INTO psychiatrists (name, specialization, degree, history, email, mobile_number, schedule, location) VALUES
('Dr. Farhana Islam','Gynaecology & Obstetrics','FCPS, MBBS','18 years in women''s reproductive health','farhana.islam@mail.com','01740-111222','Sat-Wed, 10AM-4PM','Square Hospital, Dhaka'),
('Dr. Nadia Sultana','PCOS & Hormonal Health','MD, Endocrinology','Specialist in PCOS, thyroid and hormones','nadia.sultana@mail.com','01741-222333','Sun-Thu, 3PM-8PM','Labaid Hospital, Dhaka'),
('Dr. Rehnuma Karim','Adolescent Gynaecology','FCPS','Focus on teens and menstrual disorders','rehnuma.karim@mail.com','01742-333444','Sat-Tue, 11AM-3PM','United Hospital, Dhaka'),
('Dr. Sabrina Haque','Menstrual & Pelvic Health','MBBS, MS','Endometriosis and painful periods','sabrina.haque@mail.com','01743-444555','Mon-Fri, 5PM-9PM','Evercare Hospital, Dhaka'),
('Dr. Tahmina Akter','Reproductive Endocrinology','MD','Fertility and cycle regulation','tahmina.akter@mail.com','01744-555666','Sun-Wed, 9AM-1PM','BSMMU, Dhaka'),
('Dr. Ayesha Siddiqua','Women''s Mental Health','PhD Psychology','PMS, PMDD and mood across the cycle','ayesha.siddiqua2@mail.com','01745-666777','Sat-Thu, 4PM-8PM','Popular Diagnostic, Dhanmondi');

CREATE TABLE IF NOT EXISTS doctor_reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  doctor_id INT NOT NULL,
  user_id INT,
  rating TINYINT,
  comment TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (doctor_id) REFERENCES psychiatrists(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
);


-- MOOD ROOMS: shared media wall, chat, and presence
CREATE TABLE IF NOT EXISTS room_media (
  id INT AUTO_INCREMENT PRIMARY KEY, mood VARCHAR(30) NOT NULL, user_id INT,
  media_type ENUM('song','movie','book') NOT NULL DEFAULT 'song',
  title VARCHAR(200) NOT NULL, url VARCHAR(600) NOT NULL,
  added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS room_messages (
  id INT AUTO_INCREMENT PRIMARY KEY, mood VARCHAR(30) NOT NULL, user_id INT,
  message VARCHAR(500) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS room_presence (
  mood VARCHAR(30) NOT NULL, user_id INT NOT NULL, last_seen TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (mood, user_id), FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- accessible e-book links
ALTER TABLE books ADD COLUMN IF NOT EXISTS source_url VARCHAR(300) NULL;

-- community photos + likes
ALTER TABLE community_posts ADD COLUMN IF NOT EXISTS image VARCHAR(255) NULL;
CREATE TABLE IF NOT EXISTS community_likes (
  post_id INT NOT NULL, user_id INT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (post_id,user_id),
  FOREIGN KEY (post_id) REFERENCES community_posts(post_id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);
