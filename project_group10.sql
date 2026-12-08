DROP DATABASE IF EXISTS cse370_project;
CREATE DATABASE cse370_project CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cse370_project;
SET NAMES utf8mb4;

-- USERS (main login table)
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    user_name VARCHAR(50) UNIQUE NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    unique_code VARCHAR(12) NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    gender ENUM('female','male','other'),
    avatar VARCHAR(255) NULL,
    role ENUM('user','partner','admin') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- PATIENT 
CREATE TABLE patient (
    patient_id INT PRIMARY KEY,
    medical_notes TEXT,
    FOREIGN KEY (patient_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- PARTNER 
CREATE TABLE partner (
    partner_id INT PRIMARY KEY,
    relationship_status VARCHAR(50),
    linked_patient_id INT,
    FOREIGN KEY (partner_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (linked_patient_id) REFERENCES patient(patient_id) ON DELETE CASCADE
);

-- PSYCHIATRISTS / SUPPORT 
CREATE TABLE psychiatrists (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    specialization VARCHAR(120),
    degree VARCHAR(120),
    history TEXT,
    email VARCHAR(200) UNIQUE,
    mobile_number VARCHAR(20),
    schedule VARCHAR(120),
    location VARCHAR(200)
);

INSERT INTO psychiatrists 
(id, name, specialization, degree, history, email, mobile_number, schedule, location) VALUES
(1, 'Dr. Ayesha Rahman', 'Clinical Psychology', 'PhD', '15 years experience in mood disorders', 'ayesha.rahman@mail.com', '01711-123456', 'Sat-Thu, 10AM-2PM', 'Square Hospital, Dhaka'),
(2, 'Dr. Tanvir Hossain', 'Child Psychiatry', 'MD', '10 years working with children and adolescents', 'tanvir.hossain@mail.com', '01712-223344', 'Sat-Wed, 4PM-8PM', 'Evercare Hospital, Dhaka'),
(3, 'Dr. Nabila Karim', 'Neuropsychiatry', 'PhD', 'Researcher in brain-behavior relationships', 'nabila.karim@mail.com', '01713-334455', 'Sun-Thu, 3PM-7PM', 'United Hospital, Dhaka'),
(4, 'Dr. Farhan Ahmed', 'Addiction Psychiatry', 'MD', 'Specialist in addiction recovery programs', 'farhan.ahmed@mail.com', '01714-445566', 'Sat-Tue, 5PM-9PM', 'Bangladesh Medical College Hospital'),
(5, 'Dr. Samira Chowdhury', 'Forensic Psychiatry', 'MD', 'Expert in legal aspects of psychiatry', 'samira.chowdhury@mail.com', '01715-556677', 'Mon-Fri, 11AM-3PM', 'BSMMU (PG Hospital), Dhaka'),
(6, 'Dr. Imran Khan', 'General Psychiatry', 'MBBS, FCPS', '12 years in general adult psychiatry', 'imran.khan@mail.com', '01716-667788', 'Sat-Thu, 6PM-9PM', 'Ibn Sina Hospital, Dhaka'),
(7, 'Dr. Rina Akter', 'Geriatric Psychiatry', 'MD', 'Focus on elderly mental health', 'rina.akter@mail.com', '01717-778899', 'Sun-Wed, 2PM-6PM', 'Popular Diagnostic Centre, Dhanmondi'),
(8, 'Dr. Omar Siddiqui', 'Psychotherapy', 'PhD', 'Specialized in CBT and talk therapy', 'omar.siddiqui@mail.com', '01718-889900', 'Sat-Thu, 9AM-1PM', 'Labaid Hospital, Dhaka'),
(9, 'Dr. Nusrat Jahan', 'Anxiety Disorders', 'PhD', 'Specialist in treating anxiety & panic disorders', 'nusrat.jahan@mail.com', '01719-990011', 'Mon-Fri, 4PM-8PM', 'Square Hospital, Dhaka'),
(10, 'Dr. Mahmud Hasan', 'Mood Disorders', 'MD', 'Expert in depression and bipolar disorder', 'mahmud.hasan@mail.com', '01720-101112', 'Sat-Tue, 10AM-2PM', 'Green Life Hospital, Dhaka'),
(11, 'Dr. Shaila Begum', 'Eating Disorders', 'PhD', '10 years in eating behavior research', 'shaila.begum@mail.com', '01721-121314', 'Sun-Wed, 5PM-9PM', 'Ibn Sina Hospital, Dhaka'),
(12, 'Dr. Rakibul Islam', 'Trauma Psychiatry', 'MD', 'Focus on PTSD and trauma recovery', 'rakibul.islam@mail.com', '01722-141516', 'Mon-Fri, 2PM-6PM', 'Evercare Hospital, Dhaka'),
(13, 'Dr. Faria Rahim', 'Community Psychiatry', 'PhD', 'Works with NGOs for community awareness', 'faria.rahim@mail.com', '01723-161718', 'Sat-Wed, 3PM-7PM', 'BRB Hospital, Dhaka'),
(14, 'Dr. Arif Chowdhury', 'Sleep Disorders', 'MD', 'Specialist in insomnia and circadian issues', 'arif.chowdhury@mail.com', '01724-181920', 'Sun-Thu, 11AM-2PM', 'Square Hospital, Dhaka'),
(15, 'Dr. Lubna Sultana', 'Child & Adolescent Psychiatry', 'PhD', 'Focus on ADHD and school psychology', 'lubna.sultana@mail.com', '01725-202122', 'Sat-Tue, 4PM-8PM', 'Labaid Hospital, Dhaka'),
(16, 'Dr. Hasan Mahmud', 'Occupational Psychiatry', 'MD', 'Workplace stress and performance issues', 'hasan.mahmud@mail.com', '01726-222324', 'Mon-Fri, 9AM-1PM', 'BSMMU (PG Hospital), Dhaka'),
(17, 'Dr. Maria Akhter', 'Perinatal Psychiatry', 'PhD', 'Focus on mothers during pregnancy and postpartum', 'maria.akhter@mail.com', '01727-242526', 'Sat-Wed, 5PM-9PM', 'United Hospital, Dhaka'),
(18, 'Dr. Shafiqul Alam', 'Psychopharmacology', 'MD', '15 years in psychiatric medications', 'shafiqul.alam@mail.com', '01728-262728', 'Sun-Thu, 6PM-9PM', 'Ibn Sina Hospital, Dhaka'),
(19, 'Dr. Ruksana Haque', 'Personality Disorders', 'PhD', 'Expert in borderline and narcissistic PD', 'ruksana.haque@mail.com', '01729-282930', 'Sat-Tue, 2PM-6PM', 'Popular Diagnostic Centre, Dhanmondi'),
(20, 'Dr. Jahidul Bari', 'Emergency Psychiatry', 'MD', 'Specialist in acute psychiatric care', 'jahidul.bari@mail.com', '01730-303132', '24/7 Emergency', 'BSMMU (PG Hospital), Dhaka');

-- women's-health specialists (added to the doctors directory)
INSERT INTO psychiatrists (name, specialization, degree, history, email, mobile_number, schedule, location) VALUES
('Dr. Farhana Islam','Gynaecology & Obstetrics','FCPS, MBBS','18 years in women''s reproductive health','farhana.islam@mail.com','01740-111222','Sat-Wed, 10AM-4PM','Square Hospital, Dhaka'),
('Dr. Nadia Sultana','PCOS & Hormonal Health','MD, Endocrinology','Specialist in PCOS, thyroid and hormones','nadia.sultana@mail.com','01741-222333','Sun-Thu, 3PM-8PM','Labaid Hospital, Dhaka'),
('Dr. Rehnuma Karim','Adolescent Gynaecology','FCPS','Focus on teens and menstrual disorders','rehnuma.karim@mail.com','01742-333444','Sat-Tue, 11AM-3PM','United Hospital, Dhaka'),
('Dr. Sabrina Haque','Menstrual & Pelvic Health','MBBS, MS','Endometriosis and painful periods','sabrina.haque@mail.com','01743-444555','Mon-Fri, 5PM-9PM','Evercare Hospital, Dhaka'),
('Dr. Tahmina Akter','Reproductive Endocrinology','MD','Fertility and cycle regulation','tahmina.akter@mail.com','01744-555666','Sun-Wed, 9AM-1PM','BSMMU, Dhaka'),
('Dr. Ayesha Siddiqua','Women''s Mental Health','PhD Psychology','PMS, PMDD and mood across the cycle','ayesha.siddiqua2@mail.com','01745-666777','Sat-Thu, 4PM-8PM','Popular Diagnostic, Dhanmondi');

-- DOCTOR REVIEWS (users review specialists they connected with)
CREATE TABLE doctor_reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  doctor_id INT NOT NULL,
  user_id INT,
  rating TINYINT,
  comment TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (doctor_id) REFERENCES psychiatrists(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
);





-- MENTAL HEALTH SUPPORT
CREATE TABLE mental_health_support (
    support_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100),
    content TEXT,
    category VARCHAR(50),
    date DATE,
    contact_info VARCHAR(255)
);

-- CYCLES 
CREATE TABLE cycles (
    cycle_id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NULL,
    cycle_length INT NULL,
    prediction_date DATE NULL,
    ovulation_date DATE NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);



-- SYMPTOM LOG
CREATE TABLE symptoms (
  symptom_id INT AUTO_INCREMENT PRIMARY KEY,
  symptom_name VARCHAR(80) NOT NULL,
  description VARCHAR(255) NULL
);

CREATE TABLE symptom_log (
  log_id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  date DATE NOT NULL,
  symptom_id INT NOT NULL,
  severity_level TINYINT CHECK (severity_level BETWEEN 1 AND 5),
  notes TEXT,
  predicted_advice TEXT,
  FOREIGN KEY (patient_id) REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY (symptom_id) REFERENCES symptoms(symptom_id) ON DELETE CASCADE
);

-- ACTIVITY / PRODUCTIVITY / MOOD
CREATE TABLE activity_log (
  activity_id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  date DATE NOT NULL,
  activity_description VARCHAR(255),
  mood_description VARCHAR(255),
  productivity_score TINYINT CHECK (productivity_score BETWEEN 1 AND 10),
  FOREIGN KEY (patient_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- REMINDERS
CREATE TABLE reminders (
  reminder_id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  type VARCHAR(100),
  date_time DATETIME NOT NULL,
  `trigger` ENUM(
    'custom',
    'upcoming_cycle',
    'medication',
    'doctor_appointment',
    'therapy_session',
    'mental_health_check-in',
    'exercise',
    'hydration',
    'sleep_schedule',
    'self_care'
  ) DEFAULT 'custom',
  is_sent TINYINT DEFAULT 0,
  FOREIGN KEY (patient_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- COMMUNITY POSTS (anonymous supported)
CREATE TABLE community_posts (
    post_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    content TEXT,
    post_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    anonymous_flag BOOLEAN DEFAULT 0,
    image VARCHAR(255) NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Community Comments
CREATE TABLE community_comments (
  comment_id INT AUTO_INCREMENT PRIMARY KEY,
  post_id INT NOT NULL,
  user_id INT NOT NULL,
  content TEXT NOT NULL,
  anonymous_flag TINYINT(1) DEFAULT 1,
  comment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (post_id) REFERENCES community_posts(post_id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- MENTAL HEALTH TIPS
CREATE TABLE mental_health_tips (
  support_id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(120) NOT NULL,
  content TEXT NOT NULL,
  category VARCHAR(80),
  date DATE DEFAULT (CURRENT_DATE())
);

-- CONTACTS / RECEIVES
CREATE TABLE patient_support_contacts (
  patient_id INT NOT NULL,
  psychiatrist_id INT NOT NULL,
  PRIMARY KEY (patient_id, psychiatrist_id),
  FOREIGN KEY (patient_id) REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY (psychiatrist_id) REFERENCES psychiatrists(id) ON DELETE CASCADE
);

-- REPORTS
CREATE TABLE reports (
  report_id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  file_path VARCHAR(255),
  generation_id VARCHAR(64),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (patient_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- BOOKS/ Support
CREATE TABLE books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    filename VARCHAR(255) NOT NULL,
    mood VARCHAR(30) NULL,
    source_url VARCHAR(300) NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO books (title, mood, source_url) VALUES
('Meditations - Marcus Aurelius','Calm','https://www.gutenberg.org/ebooks/2680'),
('Walden - Henry David Thoreau','Calm','https://www.gutenberg.org/ebooks/205'),
('A Christmas Carol - Charles Dickens','Happy','https://www.gutenberg.org/ebooks/46'),
('Little Women - Louisa May Alcott','Happy','https://www.gutenberg.org/ebooks/514'),
('The Wonderful Wizard of Oz - L. Frank Baum','Happy','https://www.gutenberg.org/ebooks/55'),
('The Importance of Being Earnest - Oscar Wilde','Happy','https://www.gutenberg.org/ebooks/844'),
('The Yellow Wallpaper - Charlotte Perkins Gilman','Sad','https://www.gutenberg.org/ebooks/1952'),
('Anne of Green Gables - L. M. Montgomery','Sad','https://www.gutenberg.org/ebooks/45'),
('As a Man Thinketh - James Allen','Anxious','https://www.gutenberg.org/ebooks/4507'),
('Alice''s Adventures in Wonderland - Lewis Carroll','Anxious','https://www.gutenberg.org/ebooks/11'),
('The Art of War - Sun Tzu','Focused','https://www.gutenberg.org/ebooks/132'),
('The Adventures of Sherlock Holmes - A. C. Doyle','Focused','https://www.gutenberg.org/ebooks/1661'),
('Pride and Prejudice - Jane Austen','Focused','https://www.gutenberg.org/ebooks/1342');

-- MOOD SUGGESTIONS (song / movie / book by mood)
CREATE TABLE mood_suggestions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  mood VARCHAR(30) NOT NULL,
  media_type ENUM('song','movie','book') NOT NULL,
  title VARCHAR(160) NOT NULL,
  creator VARCHAR(160),
  note VARCHAR(255)
);

-- SOCIAL ACTIVITIES (do things alone or together, by mood)
CREATE TABLE social_activities (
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

CREATE TABLE activity_participants (
  activity_id INT NOT NULL,
  user_id INT NOT NULL,
  joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (activity_id, user_id),
  FOREIGN KEY (activity_id) REFERENCES social_activities(activity_id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Seed mood suggestions (run features_update.sql on existing databases instead)
INSERT INTO mood_suggestions (mood, media_type, title, creator, note) VALUES
('Happy','song','Happy','Pharrell Williams','Instant mood lift'),
('Happy','movie','Paddington 2','Paul King','Pure feel-good'),
('Happy','book','The House in the Cerulean Sea','TJ Klune','Warm and hopeful'),
('Calm','song','Weightless','Marconi Union','Scientifically soothing'),
('Calm','movie','My Neighbor Totoro','Hayao Miyazaki','Gentle and cosy'),
('Calm','book','The Alchemist','Paulo Coelho','Quiet inspiration'),
('Sad','song','Fix You','Coldplay','Let it out'),
('Sad','movie','Inside Out','Pixar','It is okay to feel'),
('Sad','book','The Midnight Library','Matt Haig','Hopeful about second chances'),
('Anxious','song','Breathe (2 AM)','Anna Nalick','Slow it down'),
('Anxious','movie','Soul','Pixar','Finding your spark'),
('Anxious','book','Reasons to Stay Alive','Matt Haig','Comfort for hard days'),
('Energetic','song','Uptown Funk','Bruno Mars','Get moving'),
('Energetic','movie','Baby Driver','Edgar Wright','High-octane fun'),
('Energetic','book','Born to Run','Christopher McDougall','Move your body'),
('Romantic','song','Perfect','Ed Sheeran','Soft and sweet'),
('Romantic','movie','Pride & Prejudice','Joe Wright','Timeless romance'),
('Romantic','book','Pride and Prejudice','Jane Austen','The original swoon'),
('Focused','song','Time','Hans Zimmer','Deep-work soundtrack'),
('Focused','movie','The Social Network','David Fincher','Momentum and drive'),
('Focused','book','Deep Work','Cal Newport','Master concentration');




-- FEEDBACK (reviews + problem reports)
CREATE TABLE feedback (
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



-- MOOD ROOMS: shared media wall, chat, and presence
CREATE TABLE room_media (
  id INT AUTO_INCREMENT PRIMARY KEY, mood VARCHAR(30) NOT NULL, user_id INT,
  media_type ENUM('song','movie','book') NOT NULL DEFAULT 'song',
  title VARCHAR(200) NOT NULL, url VARCHAR(600) NOT NULL,
  added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
);
CREATE TABLE room_messages (
  id INT AUTO_INCREMENT PRIMARY KEY, mood VARCHAR(30) NOT NULL, user_id INT,
  message VARCHAR(500) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
);
CREATE TABLE room_presence (
  mood VARCHAR(30) NOT NULL, user_id INT NOT NULL, last_seen TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (mood, user_id), FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- COMMUNITY LIKES
CREATE TABLE community_likes (
  post_id INT NOT NULL, user_id INT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (post_id,user_id),
  FOREIGN KEY (post_id) REFERENCES community_posts(post_id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- PARTNER LINKS (consent-gated partner<->patient pairing)
CREATE TABLE partner_links (
  link_id INT AUTO_INCREMENT PRIMARY KEY,
  partner_id INT NOT NULL,
  patient_id INT NOT NULL,
  status ENUM('pending','approved','declined') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  responded_at TIMESTAMP NULL,
  UNIQUE KEY uq_pair (partner_id, patient_id),
  FOREIGN KEY (partner_id) REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY (patient_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- NOTIFICATIONS (pairing requests/responses, and general info)
CREATE TABLE notifications (
  notif_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  actor_id INT NULL,
  type VARCHAR(40) NOT NULL,
  message VARCHAR(255) NOT NULL,
  ref_id INT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY (actor_id) REFERENCES users(user_id) ON DELETE SET NULL
);
