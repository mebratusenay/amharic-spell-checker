# Datasheet for Amharic Spell Checker Dataset

**Course:** ITec4121 – Artificial Intelligence  
**Version:** 1.0 | **Date:** December 2026

---

## 1. Motivation

**Why was this dataset created?**  
To train and evaluate an Amharic spelling checker that can detect and correct common spelling errors in Ethiopic script. No large, freely-available Amharic spell-check benchmark existed for this task.

**Who created it?**  
Created as part of the ITec4121 course project. Words and sentences were collected from publicly available Amharic text sources.

---

## 2. Composition

| Component | Description | Size |
|-----------|-------------|------|
| `corpus/amharic_corpus.txt` | Amharic sentences for n-gram training | ~200 sentences |
| `database.sql` (words table) | Amharic dictionary with frequency | 130+ words |
| `evaluation/test_sentences.json` | Corrupted/original sentence pairs | 200 items |
| `database.sql` (word_suggestions) | Approved correction pairs | 12 entries |

**Languages:** Amharic (አማርኛ), Ethiopic script (Fidel)  
**Domain:** General vocabulary — nouns, verbs, adjectives, adverbs, technology terms

**What do the instances represent?**  
- Dictionary entries: individual Amharic words with POS category and frequency
- Corpus sentences: naturally occurring Amharic text
- Test sentences: paired (original, corrupted) sentences with labeled error positions

---

## 3. Collection Process

**Dictionary words** were sourced from:
- Standard Amharic vocabulary lists (school-level)
- Ethiopian government and news domain terminology
- Technology/computing loanwords used in Amharic

**Corpus sentences** were constructed to reflect:
- Common sentence patterns in Amharic
- Vocabulary domains relevant to the application (office, education, technology)

**Test sentences** were created by systematically introducing common Amharic spelling errors:
- Vowel-order substitution (e.g., ቤት → ቤቲ)
- Character deletion (e.g., ትምህርት → ትምህረት)
- Similar-looking character swap (e.g., ው → ዉ)
- Word ending changes (e.g., ሰዎች → ሰዉቅ)

---

## 4. Preprocessing

- Text stored in UTF-8 with utf8mb4 MySQL collation
- Tokenization splits on Amharic punctuation (።፣፤ etc.) and whitespace
- **No homophone collapsing** (ሀ/ሐ/ኀ, ሰ/ሠ, አ/ዐ, ጸ/ፀ preserved — see Responsible AI section)

---

## 5. Uses

**Intended use:**  
Training and evaluating an Amharic spell checker for office workers and students.

**Out-of-scope:**  
- Grammar checking
- Dialect-specific text
- Handwritten OCR output

---

## 6. Distribution

This dataset was created for educational purposes under ITec4121. It is not intended for commercial distribution. Words sourced from public Amharic texts; no personally identifiable information is included.

---

## 7. Maintenance

Maintainer: ITec4121 Project Team  
New words can be added via the Admin panel (admin/index.php → Words tab).  
Corpus can be extended by adding sentences to `corpus/amharic_corpus.txt` and re-running `python/train_ngrams.py`.

---

## 8. Responsible AI — Homophone Policy

Amharic has several sets of characters that sound alike but are **orthographically distinct**:

| Group | Characters | Sound |
|-------|-----------|-------|
| ሀ group | ሀ ሃ ሄ ሂ ሁ ሆ / ሐ ሓ ሔ ሒ ሑ ሖ / ኃ ኂ ኁ ኀ ኄ ኅ ኆ | /h/ |
| ሰ group | ሰ ሱ ሲ ሳ ሴ ስ ሶ / ሠ ሡ ሢ ሣ ሤ ሥ ሦ | /s/ |
| አ group | አ ኡ ኢ ኣ ኤ እ ኦ / ዐ ዑ ዒ ዓ ዔ ዕ ዖ | /ʔ/ |
| ጸ group | ጸ ጹ ጺ ጻ ጼ ጽ ጾ / ፀ ፁ ፂ ፃ ፄ ፅ ፆ | /tsʼ/ |

**These are NOT collapsed** in this system. Using ሰ where ሠ is correct is itself a spelling error — the checker is designed to catch exactly this type of mistake.

This follows standard Amharic orthographic practice as taught in Ethiopian schools.
