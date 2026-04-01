-- ============================================================
-- QuizForge — Nepal Knowledge Hub
-- MySQL Schema + Seed Data
-- Run once to initialise the database
-- ============================================================

CREATE DATABASE IF NOT EXISTS quizforge CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE quizforge;

-- ─── users ───────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(120)  NOT NULL,
    email       VARCHAR(191)  NOT NULL UNIQUE,
    password    VARCHAR(255)  NOT NULL,           -- bcrypt hash
    role        ENUM('user','admin') NOT NULL DEFAULT 'user',
    quizzes     INT           NOT NULL DEFAULT 0,
    best_score  INT           NOT NULL DEFAULT 0,
    active      TINYINT(1)    NOT NULL DEFAULT 1,
    created_by  INT           NULL,               -- for admin accounts
    joined      DATE          NOT NULL DEFAULT (CURDATE()),
    created_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─── questions ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS questions (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    category    VARCHAR(60)   NOT NULL,
    difficulty  ENUM('easy','medium','hard') NOT NULL DEFAULT 'easy',
    text        TEXT          NOT NULL,
    opt_a       VARCHAR(255)  NOT NULL,
    opt_b       VARCHAR(255)  NOT NULL,
    opt_c       VARCHAR(255)  NOT NULL,
    opt_d       VARCHAR(255)  NOT NULL,
    correct     TINYINT(1)    NOT NULL DEFAULT 0, -- 0=A,1=B,2=C,3=D
    explain_txt TEXT          NULL,
    added_by    INT           NULL,
    created_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (added_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─── results ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS results (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT           NOT NULL,
    category    VARCHAR(60)   NOT NULL,
    score       INT           NOT NULL DEFAULT 0,   -- percentage 0-100
    correct     INT           NOT NULL DEFAULT 0,
    wrong       INT           NOT NULL DEFAULT 0,
    played_at   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─── Seed: admin account (password: Admin@123) ───────────────
INSERT IGNORE INTO users (name, email, password, role, joined) VALUES
('Admin Nepal', 'admin@nepal.com', '$2y$12$sLm9I4pQJ2KtYObZ6cNUQe0o82X8s7q3R/6.NG5VeTqHp3RNGGqpi', 'admin', CURDATE());
-- NOTE: If the hash above doesn't work, regenerate it with: password_hash('Admin@123', PASSWORD_BCRYPT, ['cost'=>12])

-- ─── Seed: Questions — Nepal History ─────────────────────────
INSERT INTO questions (category, difficulty, text, opt_a, opt_b, opt_c, opt_d, correct) VALUES
('nepal-history','easy','When was Nepal unified under Prithvi Narayan Shah?','1768','1801','1752','1790',0),
('nepal-history','easy','What was the first name of the city now known as Kathmandu?','Kantipur','Lalitpur','Bhaktapur','Patan',0),
('nepal-history','medium','Which battle of 1767 saw the British East India Company defeated by Nepal?','Battle of Sindhuli','Battle of Nalapani','Battle of Makwanpur','Battle of Kirtipur',0),
('nepal-history','hard','The Sugauli Treaty was signed between Nepal and the British East India Company in which year?','1816','1814','1820','1823',0),
('nepal-history','medium','Who was the first Rana Prime Minister of Nepal?','Jung Bahadur Rana','Bir Shumsher Rana','Chandra Shumsher Rana','Dev Shumsher Rana',0),
('nepal-history','easy','In which year did Nepal abolish the monarchy and become a federal democratic republic?','2008','2006','2010','2007',0),
('nepal-history','hard','Who was the last king of Nepal?','Gyanendra','Birendra','Dipendra','Mahendra',0),
('nepal-history','medium','What is the historical name for the Kathmandu Valley civilization associated with the Licchavi dynasty?','Licchavi Kingdom','Kirant Kingdom','Malla Kingdom','Gurkha Kingdom',0),
('nepal-history','easy','In which year did the great earthquake devastate Nepal, including Kathmandu?','2015','2010','2012','2018',0),
('nepal-history','hard','Who established the Malla dynasty that ruled the Kathmandu Valley for several centuries?','Ari Malla','Jayasthiti Malla','Yaksha Malla','Prithvi Malla',0),
('nepal-history','medium','Which year did the People''s Movement (Jana Andolan II) restore democracy in Nepal?','2006','2004','2008','2010',0),
('nepal-history','easy','What is the name of the royal massacre that killed most of the Nepali royal family in 2001?','Narayanhiti Palace Massacre','Singha Durbar Massacre','Hanuman Dhoka Incident','Royal Court Tragedy',0),
('nepal-history','medium','Which Nepali ruler introduced the Muluki Ain, the first legal code of Nepal?','Jung Bahadur Rana','Prithvi Narayan Shah','Gyanendra','Birendra',0),
('nepal-history','hard','In what year did Nepal join the United Nations?','1955','1960','1945','1965',0),
('nepal-history','medium','Which country first recognised Nepal as an independent state?','Great Britain','India','China','USA',0),

-- ─── Nepal Geography ─────────────────────────────────────────
('nepal-geo','easy','What is the capital city of Nepal?','Kathmandu','Pokhara','Biratnagar','Lalitpur',0),
('nepal-geo','easy','Mount Everest is known as "Sagarmatha" in Nepali. What does Sagarmatha mean?','Goddess of the Sky / Forehead of the Sky','Mother of the World','Peak of Heaven','Sky Goddess',0),
('nepal-geo','medium','How many provinces does Nepal have after the 2015 constitution?','7','5','6','8',0),
('nepal-geo','easy','Which river is considered the holiest in Nepal?','Bagmati','Koshi','Gandaki','Karnali',0),
('nepal-geo','hard','Which is the longest river in Nepal?','Karnali','Koshi','Gandaki','Mahakali',0),
('nepal-geo','medium','What is the highest lake in Nepal?','Tilicho Lake','Rara Lake','Phewa Lake','Begnas Lake',0),
('nepal-geo','easy','What is the approximate area of Nepal in square kilometres?','147,181','100,000','180,000','125,000',0),
('nepal-geo','medium','Which of these cities is located in the Terai region?','Birgunj','Pokhara','Dharan','Namche Bazaar',0),
('nepal-geo','hard','Kangchenjunga, the third-highest mountain in the world, lies on the border of Nepal and which other country?','India','China','Bhutan','Bangladesh',0),
('nepal-geo','easy','Nepal is landlocked and shares borders with two countries. Which are they?','India and China','India and Bhutan','China and Bangladesh','India and Tibet',0),
('nepal-geo','medium','What is the name of the lowest point in Nepal?','Kechana Kalan','Terai Plain','Chitwan Valley','Rapti Basin',0),
('nepal-geo','medium','Which national park in Nepal is famous for the one-horned rhinoceros?','Chitwan National Park','Bardia National Park','Langtang National Park','Sagarmatha National Park',0),
('nepal-geo','hard','What is the elevation of Mount Everest in metres?','8,848.86','8,844','8,850','8,848',0),
('nepal-geo','easy','Which city in Nepal is known as the "City of Lakes"?','Pokhara','Kathmandu','Janakpur','Dharan',0),
('nepal-geo','medium','The Annapurna Conservation Area is located in which district?','Kaski','Mustang','Dolpa','Manang',0),

-- ─── Nepal Culture ────────────────────────────────────────────
('nepal-culture','easy','What is the national festival of Nepal celebrated for 15 days in autumn?','Dashain','Tihar','Holi','Teej',0),
('nepal-culture','easy','What is the national flower of Nepal?','Rhododendron (Laliguras)','Lotus','Marigold','Jasmine',0),
('nepal-culture','medium','Which traditional Newari city, listed as a UNESCO World Heritage Site, is also called Lalitpur?','Patan','Bhaktapur','Kirtipur','Thimi',0),
('nepal-culture','hard','What is the name of the living goddess tradition in Nepal?','Kumari','Devi','Shakti','Devi Mata',0),
('nepal-culture','easy','What is the national animal of Nepal?','Cow','Tiger','Snow Leopard','Elephant',0),
('nepal-culture','medium','The Pashupatinath Temple is dedicated to which Hindu deity?','Lord Shiva','Lord Vishnu','Lord Brahma','Goddess Durga',0),
('nepal-culture','easy','What is the national bird of Nepal?','Danphe (Himalayan Monal)','Peacock','Eagle','Sparrow',0),
('nepal-culture','hard','Which Thangka painting school is most famous in Nepal for its classical Buddhist style?','Karma Gardri','Menri','Encampment Style','Dolpo Style',0),
('nepal-culture','medium','Indra Jatra is a major festival celebrated primarily in which city?','Kathmandu','Bhaktapur','Patan','Pokhara',0),
('nepal-culture','easy','What is "Dal Bhat", the staple food of Nepal, made of?','Lentil soup and rice','Bread and butter','Rice and vegetables','Wheat and curry',0),
('nepal-culture','medium','Which Nepali instrument is a classical stringed instrument played with a bow?','Sarangi','Madal','Bansuri','Dhime',0),
('nepal-culture','hard','The UNESCO-listed Lumbini is the birthplace of which historical figure?','Gautama Buddha','Mahavira','Ashoka','Adi Shankaracharya',0),
('nepal-culture','easy','Tihar festival includes worshipping of which animal on the second day (Kukur Tihar)?','Dog','Cow','Crow','Snake',0),
('nepal-culture','medium','What does the Nepali word "Namaste" symbolise?','I bow to the divine in you','Good morning','Welcome','Peace be with you',0),
('nepal-culture','hard','Which ancient script was historically used to write Nepali and Sanskrit in the Kathmandu Valley?','Prachalit / Ranjana script','Devanagari','Brahmi','Kaithi',0),

-- ─── Nepal Politics ───────────────────────────────────────────
('nepal-politics','medium','How many houses does Nepal''s Federal Parliament have?','2','1','3','4',0),
('nepal-politics','easy','What is the name of Nepal''s lower house of parliament?','House of Representatives','National Assembly','Rashtriya Sabha','Federal Council',0),
('nepal-politics','hard','Who was Nepal''s first female President?','Bidhya Devi Bhandari','Onsari Gharti','Sushila Karki','Pampha Bhusal',0),
('nepal-politics','medium','Which political party won the most seats in Nepal''s 2022 general election?','CPN-UML','Nepali Congress','CPN (Maoist Center)','RSP',0),
('nepal-politics','easy','What does "CPN-UML" stand for in Nepali politics?','Communist Party of Nepal (Unified Marxist–Leninist)','Congress Party of Nepal-United Maoists-Leninists','Central Party Nepal-United Marxist Leaders','Coalition Party of Nepal-Unified Marxist League',0),
('nepal-politics','medium','Which agreement in 2005 united the Seven-Party Alliance with the Maoists?','12-Point Agreement','Sugauli Agreement','Peace Accord','Loktantra Pact',0),
('nepal-politics','hard','What is the name of the political system Nepal used from 1960 to 1990?','Panchayat System','Rana Oligarchy','Shah Monarchy','Federal Republic',0),
('nepal-politics','medium','Nepal''s constitution designates the country as a secular state. When was this declared?','2007 (interim constitution)','2015','2008','2012',0),
('nepal-politics','easy','What is the minimum age to vote in Nepal?','18 years','21 years','16 years','20 years',0),
('nepal-politics','hard','Who was Nepal''s first elected Prime Minister in 1959?','Bishweshwar Prasad Koirala','Matrika Prasad Koirala','Tanka Prasad Acharya','Mohan Shumsher Rana',0),
('nepal-politics','medium','Which body is responsible for holding elections in Nepal?','Election Commission','Supreme Court','Federal Parliament','Ministry of Home Affairs',0),
('nepal-politics','easy','What is the role of the President in Nepal''s federal system?','Ceremonial head of state','Head of government','Chief Justice','Commander of Army',0),
('nepal-politics','medium','Which political figure is known as "Prachanda" in Nepal?','Pushpa Kamal Dahal','Baburam Bhattarai','KP Sharma Oli','Sher Bahadur Deuba',0),
('nepal-politics','hard','What was the name of the federal constitution document adopted in 2015?','Constitution of Nepal 2015','Interim Constitution 2007','Federal Governance Act','People''s Charter 2015',0),
('nepal-politics','medium','Which treaty defines Nepal''s relationship with India and is often debated?','Treaty of Peace and Friendship 1950','Treaty of Sugauli 1816','Treaty of Kathmandu 1923','Mahakali Treaty 1996',0),

-- ─── General Knowledge ────────────────────────────────────────
('general-knowledge','easy','Which is the largest continent in the world?','Asia','Africa','North America','Europe',0),
('general-knowledge','easy','What is the chemical symbol for Gold?','Au','Ag','Fe','Cu',0),
('general-knowledge','medium','In what year did the World Wide Web become publicly available?','1991','1989','1995','1985',0),
('general-knowledge','medium','Which planet has the most moons in our solar system?','Saturn','Jupiter','Uranus','Neptune',0),
('general-knowledge','easy','What is the process by which plants convert sunlight into food?','Photosynthesis','Respiration','Transpiration','Osmosis',0),
('general-knowledge','easy','How many bones are there in the adult human body?','206','208','200','212',0),
('general-knowledge','medium','What is the speed of light in a vacuum?','3 × 10⁸ m/s','3 × 10⁶ m/s','3 × 10¹⁰ m/s','1.5 × 10⁸ m/s',0),
('general-knowledge','easy','Which gas is most abundant in Earth''s atmosphere?','Nitrogen','Oxygen','Carbon Dioxide','Argon',0),
('general-knowledge','medium','Who painted the Mona Lisa?','Leonardo da Vinci','Michelangelo','Raphael','Caravaggio',0),
('general-knowledge','easy','What is the largest ocean on Earth?','Pacific Ocean','Atlantic Ocean','Indian Ocean','Arctic Ocean',0),
('general-knowledge','medium','Which element has the atomic number 1?','Hydrogen','Helium','Oxygen','Carbon',0),
('general-knowledge','hard','What is the Fibonacci sequence?','Each number is the sum of the two preceding ones','Each number is double the previous','Each number is the square of its position','Each number increases by a fixed amount',0),
('general-knowledge','easy','In which country is the Great Wall located?','China','Japan','India','Mongolia',0),
('general-knowledge','medium','What is the SI unit of electric current?','Ampere','Volt','Watt','Ohm',0),
('general-knowledge','hard','What does DNA stand for?','Deoxyribonucleic Acid','Deoxyribose Nuclear Acid','Di-nitrogen Amino Acid','Deoxynucleotide Amino Acid',0),
('general-knowledge','easy','Which country is the largest by land area?','Russia','Canada','China','USA',0),
('general-knowledge','medium','How many planets are in our solar system?','8','9','7','10',0),
('general-knowledge','hard','What is the principle of Occam''s Razor?','The simplest explanation is usually correct','Complex solutions are more reliable','Nature abhors a vacuum','Every action has an equal reaction',0),
('general-knowledge','easy','What is the boiling point of water at sea level in Celsius?','100°C','90°C','110°C','98°C',0),
('general-knowledge','medium','Who developed the theory of general relativity?','Albert Einstein','Isaac Newton','Niels Bohr','Max Planck',0),
('general-knowledge','hard','What is the Turing Test?','A test to determine if a machine can exhibit intelligent behavior indistinguishable from a human','A test of computing speed','A test of network bandwidth','A test of encryption strength',0);
