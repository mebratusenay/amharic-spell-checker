-- ============================================
-- Amharic Spelling Checker Database
-- ITec4121 – Artificial Intelligence Project
-- ============================================

CREATE DATABASE IF NOT EXISTS amharic_spell_checker CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE amharic_spell_checker;

-- ============================================
-- Table 1: users
-- ============================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- Table 2: words (Amharic Dictionary)
-- ============================================
CREATE TABLE IF NOT EXISTS words (
    id INT AUTO_INCREMENT PRIMARY KEY,
    amharic_word VARCHAR(100) NOT NULL UNIQUE,
    root_word VARCHAR(100) DEFAULT NULL,
    category ENUM('noun','verb','adjective','adverb','other') DEFAULT 'other',
    frequency INT DEFAULT 1,
    added_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (added_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- Table 3: corrections
-- ============================================
CREATE TABLE IF NOT EXISTS corrections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    wrong_word VARCHAR(100) NOT NULL,
    suggested_word VARCHAR(100) NOT NULL,
    user_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- Table 4: check_history
-- ============================================
CREATE TABLE IF NOT EXISTS check_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    original_text TEXT NOT NULL,
    result JSON DEFAULT NULL,
    error_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- Table 5: word_suggestions
-- ============================================
CREATE TABLE IF NOT EXISTS word_suggestions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    wrong_word VARCHAR(100) NOT NULL,
    correct_word VARCHAR(100) NOT NULL,
    frequency INT DEFAULT 1,
    approved TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- Table 6: feedback
-- ============================================
CREATE TABLE IF NOT EXISTS feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- Table 7: ngrams (N-Gram Language Model)
-- Populated by python/train_ngrams.py
-- ============================================
CREATE TABLE IF NOT EXISTS ngrams (
    id INT AUTO_INCREMENT PRIMARY KEY,
    word1 VARCHAR(100) NOT NULL,
    word2 VARCHAR(100) NOT NULL,
    count INT DEFAULT 1,
    UNIQUE KEY uq_bigram (word1, word2)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- Default Admin User
-- Password: password
-- Hash generated fresh (bcrypt cost 10)
-- ============================================
INSERT INTO users (username, email, password, role) VALUES
('admin', 'admin@asc.com', '$2y$10$TKh8H1.PfQ1gKf3UknDm.uBgRHLTG9QTzGNW7E7G.VXa8VX3OiSfW', 'admin');

-- ============================================
-- Sample Amharic Dictionary Words
-- ============================================
INSERT INTO words (amharic_word, root_word, category, frequency) VALUES
-- ስሞች (Nouns)
('ሰው', 'ሰው', 'noun', 100),
('ቤት', 'ቤት', 'noun', 95),
('ውሃ', 'ውሃ', 'noun', 90),
('እናት', 'እናት', 'noun', 88),
('አባት', 'አባት', 'noun', 87),
('ልጅ', 'ልጅ', 'noun', 85),
('መጽሐፍ', 'መጽሐፍ', 'noun', 80),
('ት/ቤት', 'ት/ቤት', 'noun', 78),
('መምህር', 'መምህር', 'noun', 75),
('ተማሪ', 'ተማሪ', 'noun', 74),
('ሀገር', 'ሀገር', 'noun', 73),
('ከተማ', 'ከተማ', 'noun', 72),
('ሰዓት', 'ሰዓት', 'noun', 70),
('ቀን', 'ቀን', 'noun', 69),
('ሌሊት', 'ሌሊት', 'noun', 68),
('ጠዋት', 'ጠዋት', 'noun', 67),
('ምሽት', 'ምሽት', 'noun', 66),
('ምግብ', 'ምግብ', 'noun', 65),
('ዳቦ', 'ዳቦ', 'noun', 64),
('ወተት', 'ወተት', 'noun', 63),
('ስጋ', 'ስጋ', 'noun', 62),
('አትክልት', 'አትክልት', 'noun', 61),
('ፍሬ', 'ፍሬ', 'noun', 60),
('ሰማይ', 'ሰማይ', 'noun', 59),
('ምድር', 'ምድር', 'noun', 58),
('ፀሐይ', 'ፀሐይ', 'noun', 57),
('ጨረቃ', 'ጨረቃ', 'noun', 56),
('ኮከብ', 'ኮከብ', 'noun', 55),
('ወንዝ', 'ወንዝ', 'noun', 54),
('ተራራ', 'ተራራ', 'noun', 53),
('ጫካ', 'ጫካ', 'noun', 52),
('መንገድ', 'መንገድ', 'noun', 51),
('መኪና', 'መኪና', 'noun', 50),
('አውሮፕላን', 'አውሮፕላን', 'noun', 49),
('ስልክ', 'ስልክ', 'noun', 48),
('ኮምፒውተር', 'ኮምፒውተር', 'noun', 47),
('ሆስፒታል', 'ሆስፒታል', 'noun', 46),
('ዶክተር', 'ዶክተር', 'noun', 45),
('ፖሊስ', 'ፖሊስ', 'noun', 44),
('ባንክ', 'ባንክ', 'noun', 43),
('ገበያ', 'ገበያ', 'noun', 42),
('ሱቅ', 'ሱቅ', 'noun', 41),
('ሆቴል', 'ሆቴል', 'noun', 40),
('ቤተ-ክርስቲያን', 'ቤተ-ክርስቲያን', 'noun', 39),
('መስጊድ', 'መስጊድ', 'noun', 38),
('ፓርክ', 'ፓርክ', 'noun', 37),
('ስታዲየም', 'ስታዲየም', 'noun', 36),
('ዩኒቨርሲቲ', 'ዩኒቨርሲቲ', 'noun', 35),
('ቢሮ', 'ቢሮ', 'noun', 34),
('ሥራ', 'ሥራ', 'noun', 33),
-- ግሶች (Verbs)
('ሄደ', 'ሄደ', 'verb', 90),
('መጣ', 'መጣ', 'verb', 89),
('ተናገረ', 'ተናገረ', 'verb', 88),
('ሠራ', 'ሠራ', 'verb', 87),
('ተማረ', 'ተማረ', 'verb', 86),
('አነበበ', 'ነበበ', 'verb', 85),
('ጻፈ', 'ጻፈ', 'verb', 84),
('በላ', 'በላ', 'verb', 83),
('ጠጣ', 'ጠጣ', 'verb', 82),
('ተኛ', 'ተኛ', 'verb', 81),
('ተነሳ', 'ነሳ', 'verb', 80),
('ሮጠ', 'ሮጠ', 'verb', 79),
('ዘፈነ', 'ዘፈነ', 'verb', 78),
('ጨፈረ', 'ጨፈረ', 'verb', 77),
('አለቀሰ', 'አለቀሰ', 'verb', 76),
('ሳቀ', 'ሳቀ', 'verb', 75),
('ፈራ', 'ፈራ', 'verb', 74),
('ወደደ', 'ወደደ', 'verb', 73),
('ጠላ', 'ጠላ', 'verb', 72),
('ረዳ', 'ረዳ', 'verb', 71),
-- ቅጽሎች (Adjectives)
('ጥሩ', 'ጥሩ', 'adjective', 90),
('መጥፎ', 'መጥፎ', 'adjective', 88),
('ትልቅ', 'ትልቅ', 'adjective', 87),
('ትንሽ', 'ትንሽ', 'adjective', 86),
('አዲስ', 'አዲስ', 'adjective', 85),
('አሮጌ', 'አሮጌ', 'adjective', 84),
('ቆንጆ', 'ቆንጆ', 'adjective', 83),
('ደስ', 'ደስ', 'adjective', 82),
('ሀዘን', 'ሀዘን', 'adjective', 81),
('ፈጣን', 'ፈጣን', 'adjective', 80),
('ዝግተኛ', 'ዝግተኛ', 'adjective', 79),
('ሞቃት', 'ሞቃት', 'adjective', 78),
('ቀዝቃዛ', 'ቀዝቃዛ', 'adjective', 77),
('ረጅም', 'ረጅም', 'adjective', 76),
('አጭር', 'አጭር', 'adjective', 75),
('ደፋር', 'ደፋር', 'adjective', 74),
('ፈሪ', 'ፈሪ', 'adjective', 73),
('ብልህ', 'ብልህ', 'adjective', 72),
('ሞኝ', 'ሞኝ', 'adjective', 71),
('ሀብታም', 'ሀብታም', 'adjective', 70),
('ድሃ', 'ድሃ', 'adjective', 69),
-- ተውሳከ ቃላት (Adverbs)
('ፈጥኖ', 'ፈጥኖ', 'adverb', 80),
('ቀስ', 'ቀስ', 'adverb', 79),
('አሁን', 'አሁን', 'adverb', 78),
('ትናንት', 'ትናንት', 'adverb', 77),
('ነገ', 'ነገ', 'adverb', 76),
('ብዙ', 'ብዙ', 'adverb', 75),
('ጥቂት', 'ጥቂት', 'adverb', 74),
('እዚህ', 'እዚህ', 'adverb', 73),
('እዚያ', 'እዚያ', 'adverb', 72),
('ሁልጊዜ', 'ሁልጊዜ', 'adverb', 71),
('አንዳንድ', 'አንዳንድ', 'adverb', 70),
('በጣም', 'በጣም', 'adverb', 69),
('ደህና', 'ደህና', 'adverb', 68),
('እንደዚህ', 'እንደዚህ', 'adverb', 67),
('እንዴት', 'እንዴት', 'adverb', 66);

-- ============================================
-- Sample Word Suggestions (from Proposal Examples)
-- ============================================
INSERT INTO word_suggestions (wrong_word, correct_word, frequency, approved) VALUES
('ኢትዮፒያ',   'ኢትዮጵያ',   15, 1),
('ትምህረት',   'ትምህርት',   12, 1),
('አዲሥ',     'አዲስ',     10, 1),
('ሰዉ',      'ሰው',      10, 1),
('ቤቲ',      'ቤት',       8, 1),
('ምድብ',     'ምግብ',      7, 1),
('ፀሃይ',     'ፀሐይ',      9, 1),
('ተራሮ',     'ተራራ',     6, 1),
('ኮምፒዩተር',  'ኮምፒውተር',  8, 1),
('ዩንቨርሲቲ',  'ዩኒቨርሲቲ',  7, 1),
('ምሁር',     'ምሁር',      5, 1),
('እንኳን',    'እንኳን',     5, 1);

-- ============================================
-- Extra Dictionary Words (from Proposal scope)
-- ============================================
INSERT IGNORE INTO words (amharic_word, root_word, category, frequency) VALUES
('ኢትዮጵያ',   'ኢትዮጵያ',  'noun',      99),
('ትምህርት',   'ትምህርት',  'noun',      95),
('አዲስ',     'አዲስ',    'adjective', 85),
('ቋንቋ',     'ቋንቋ',    'noun',      80),
('ፊደል',     'ፊደል',    'noun',      78),
('ፊደላት',    'ፊደል',    'noun',      75),
('ጽሑፍ',    'ጽሑፍ',   'noun',      74),
('ሰነድ',     'ሰነድ',    'noun',      73),
('ስህተት',    'ስህተት',   'noun',      72),
('ትክክለኛ',   'ትክክለኛ', 'adjective', 71),
('ፈተና',     'ፈተና',    'noun',      70),
('ምርምር',    'ምርምር',   'noun',      69),
('ዘጋቢ',     'ዘጋቢ',    'noun',      68),
('ቴክኖሎጂ',  'ቴክኖሎጂ', 'noun',      67),
('ሶፍትዌር',  'ሶፍትዌር', 'noun',      66),
('ሃርድዌር',  'ሃርድዌር', 'noun',      65),
('ፕሮግራም',  'ፕሮግራም', 'noun',      64),
('መረጃ',    'መረጃ',    'noun',      63),
('ዲጂታል',   'ዲጂታል',  'adjective', 62),
('አርቴፊሻል', 'አርቴፊሻል','adjective', 61),
('ኢንተርኔት', 'ኢንተርኔት','noun',      60),
('ዌብሳይት',  'ዌብሳይት', 'noun',      59),
('ፕሮጀክት',  'ፕሮጀክት', 'noun',      58),
('ሪፖርት',   'ሪፖርት',  'noun',      57),
('ደብዳቤ',   'ደብዳቤ',  'noun',      56),
('ጋዜጠኛ',   'ጋዜጠኛ',  'noun',      55),
('ጽሕፈት',   'ጽሕፈት',  'noun',      54),
('ማስታወሻ',  'ማስታወሻ', 'noun',      53),
('ትርጉም',   'ትርጉም',  'noun',      52),
('ፊደል',    'ፊደል',   'noun',      51);
