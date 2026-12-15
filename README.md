# የአማርኛ ፊደል ፈተሻ — Amharic Spelling Checker

**Course:** ITec4121 – Artificial Intelligence | Topic #26  
**Tech Stack:** Python 3 · PHP 8 · MySQL · JavaScript · CSS

---

## Overview

A web-based Amharic spelling checker that detects misspelled Ethiopic (Fidel) words and suggests corrections. The system uses two AI algorithms working together:

1. **Levenshtein Edit Distance** (at Ethiopic fidel/character level) — finds dictionary words within edit distance ≤ 2 of a misspelled word
2. **Bigram N-Gram Language Model** — re-ranks correction candidates using the context (previous word), stored in MySQL

The PHP web interface calls the Python NLP engine and falls back to a pure-PHP implementation if Python is unavailable.

---

## Project Structure

```
amharic-spell-checker/
├── python/
│   ├── nlp_engine.py        # NLP core: edit distance + n-gram
│   ├── train_ngrams.py      # Corpus → MySQL bigram trainer
│   └── evaluate.py          # Evaluation: model vs baseline
├── corpus/
│   └── amharic_corpus.txt   # Training corpus (~200 sentences)
├── evaluation/
│   ├── test_sentences.json  # 200 corrupted/original sentence pairs
│   └── results.json         # Generated evaluation report
├── docs/
│   ├── datasheet.md         # Dataset documentation
│   └── model_card.md        # Model documentation
├── includes/
│   ├── spell_checker.php    # PHP fallback spell checker
│   └── auth.php             # Authentication class
├── config/
│   └── db.php               # Database configuration
├── assets/
│   ├── css/style.css
│   └── js/app.js
├── admin/
│   └── index.php            # Admin dashboard
├── pages/
│   ├── history.php
│   └── feedback_handler.php
├── index.php                # Main web UI
├── check.php                # Spell check API endpoint
├── auth_handler.php         # Login/register/logout API
├── database.sql             # Full DB schema + seed data
└── README.md
```

---

## Requirements

- **XAMPP** (Apache + MySQL + PHP 8+)
- **Python 3.8+** with packages: `mysql-connector-python`

Install Python dependency:
```bash
pip install mysql-connector-python
```

---

## Setup Instructions

### 1. Database

1. Start XAMPP → Apache + MySQL
2. Open `http://localhost/phpmyadmin`
3. Create database `amharic_spell_checker`
4. Import `database.sql`

Then add the ngrams table (if not already in `database.sql`):
```sql
CREATE TABLE IF NOT EXISTS ngrams (
    id INT AUTO_INCREMENT PRIMARY KEY,
    word1 VARCHAR(100) NOT NULL,
    word2 VARCHAR(100) NOT NULL,
    count INT DEFAULT 1,
    UNIQUE KEY uq_bigram (word1, word2)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

### 2. Train N-Gram Model

```bash
cd python
python train_ngrams.py --db-host localhost --db-user root --db-pass "" --db-name amharic_spell_checker
```

### 3. Run the Application

Open your browser: `http://localhost/AI/amharic-spell-checker/`

**Default admin credentials:**
- Email: `admin@asc.com`
- Password: `password`

---

## How It Works

```
User types Amharic text
        │
        ▼
    index.php (UI)
        │  POST JSON
        ▼
    check.php
        │
        ├─► Python nlp_engine.py ──► 1. Normalize text
        │       (preferred)          2. Tokenize (split on ።፣ etc.)
        │                            3. Dictionary lookup
        │                            4. If wrong: edit distance ≤ 2
        │                            5. N-gram re-ranking
        │                            6. Return JSON results
        │
        └─► PHP AmharicSpellChecker (fallback if Python unavailable)
                │
                ▼
        Results displayed with:
        - Correct words: green highlight
        - Wrong words: red underline + suggestions
        - Click suggestion to auto-correct
```

---

## Running the Evaluation

```bash
cd python
python evaluate.py \
  --db-host localhost --db-user root --db-pass "" \
  --db-name amharic_spell_checker \
  --test-file ../evaluation/test_sentences.json \
  --out ../evaluation/results.json
```

This prints a comparison table of **Our Model** vs **Baseline** (dictionary-only):

```
=======================================================
  Amharic Spell Checker — Evaluation Report
=======================================================
  Sentences tested : 200
  Error words      : ...

  Metric                    Our Model     Baseline
  -----------------------------------------------
  Precision                    x.xxxx       x.xxxx
  Recall                       x.xxxx       x.xxxx
  F1 Score                     x.xxxx       x.xxxx
  Top-1 Correction Acc.        x.xxxx          N/A
=======================================================
```

---

## AI Algorithms Used

### Edit Distance (Levenshtein) — fidel level

Each Ethiopic syllable character (fidel) is one unit. The algorithm computes the minimum number of single-fidel insertions, deletions, or substitutions to transform one word into another.

Example: `ቤቲ` → `ቤት` = distance 1 (substitution: ቲ→ት)

### Bigram N-Gram Language Model

Counts co-occurrences of adjacent word pairs in the corpus. When suggesting corrections for word *w* following word *p*, candidates where `(p, candidate)` appears frequently in the corpus are scored higher.

Scoring: `score = edit_distance − log(freq) × 0.1 − bigram_count × 0.2`

---

## Responsible AI

- **ሀ/ሐ/ኀ, ሰ/ሠ, አ/ዐ, ጸ/ፀ are intentionally NOT merged** — these are distinct in standard Amharic orthography and confusing them is exactly the error the checker is designed to catch
- Text history stored per Privacy Proclamation 1321/2024 — no sensitive data, users can request deletion
- All suggestions require admin approval before affecting others
- See `docs/datasheet.md` and `docs/model_card.md` for full documentation

---

## Documentation

- 📄 [Datasheet](docs/datasheet.md) — dataset documentation
- 🤖 [Model Card](docs/model_card.md) — model documentation

---

## License

Educational use only — ITec4121, December 2026.
