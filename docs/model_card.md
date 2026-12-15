# Model Card — Amharic Spell Checker NLP Model

**Course:** ITec4121 – Artificial Intelligence  
**Version:** 1.0 | **Date:** December 2026

---

## 1. Model Details

| Field | Value |
|-------|-------|
| Model type | Rule-based NLP + statistical language model |
| Language | Amharic (አማርኛ) |
| Script | Ethiopic (Fidel) |
| Implementation | Python 3 (`python/nlp_engine.py`) + PHP fallback |
| Primary algorithm | Levenshtein edit distance (fidel-level) + Bigram N-Gram |

**Two components:**

1. **Edit Distance (Levenshtein)** — computes the minimum number of single-character (fidel) insertions, deletions, or substitutions needed to transform a misspelled word into a dictionary word. Words with distance ≤ 2 are candidate corrections.

2. **Bigram N-Gram Language Model** — trained on the Amharic corpus. When ranking candidates for a misspelled word, bigram context (the previous word) is used to boost candidates that commonly follow the previous word. This improves correction quality in context.

**Scoring formula:**
```
score = edit_distance - log(word_frequency) × 0.1 - bigram_count × 0.2
```
Lower score = better suggestion. Approved corrections always rank first (score = -10).

---

## 2. Intended Use

**Primary users:** Office workers and students writing Amharic documents.

**Intended tasks:**
- Detect misspelled Amharic words in typed text
- Suggest up to 5 ranked corrections per misspelled word
- Allow one-click correction in the web interface

**Out-of-scope:**
- Grammatical error detection
- Dialect or historical Geez text
- Proper noun checking

---

## 3. Training Data

- **Dictionary:** 130+ Amharic words with POS tags and frequency (see `database.sql`)
- **Corpus:** ~200 sentences in `corpus/amharic_corpus.txt` for bigram training
- **Approved corrections:** 12 manually-verified wrong→correct pairs

---

## 4. Evaluation

Evaluated on 200 intentionally-corrupted sentence pairs (`evaluation/test_sentences.json`).

Metrics measured:
- **Precision:** of flagged words, what fraction are truly misspelled
- **Recall:** of truly misspelled words, what fraction are caught
- **F1 Score:** harmonic mean of precision and recall
- **Top-1 Correction Accuracy:** when a word is correctly flagged, is the first suggestion the right correction

Comparison with **baseline** (dictionary lookup only, no suggestions):

| Metric | Our Model | Baseline |
|--------|-----------|----------|
| Precision | Measured at runtime | Measured at runtime |
| Recall | Measured at runtime | Measured at runtime |
| F1 | Measured at runtime | Measured at runtime |
| Top-1 Accuracy | Measured at runtime | N/A |

Run `python/evaluate.py` to generate current numbers into `evaluation/results.json`.

---

## 5. Limitations

- Dictionary is limited (~130 base words); uncommon or domain-specific words may be flagged incorrectly
- Bigram model trained on small corpus; rare word sequences may not be in the model
- No morphological analysis — inflected forms must be in the dictionary explicitly
- Context window is only 1 word (bigram); longer dependencies are not captured

---

## 6. Responsible AI

### 6.1 Homophone Fairness
The characters ሀ/ሐ/ኀ, ሰ/ሠ, አ/ዐ, ጸ/ፀ are **not normalized or merged**. This is a deliberate design choice: confusing these characters is itself a spelling error that the system is designed to detect. Collapsing them would eliminate the ability to check one of the most common Amharic spelling mistakes.

### 6.2 Privacy (Proclamation 1321/2024)
- Checked text is stored in `check_history` table for analysis and model improvement
- Users are informed that text is saved
- Guests (unauthenticated) can use the system; their checks are stored without a user ID
- No biometric or sensitive personal data is collected
- Users can request deletion of their history via the Admin panel

### 6.3 Fairness
- The dictionary includes vocabulary from multiple domains (education, technology, daily life)
- No dialect preference is encoded — standard Amharic orthography is the reference
- The system does not differentiate by user identity in its linguistic decisions

### 6.4 Human Oversight
- All word suggestions can be reviewed and approved/rejected by an admin before they affect other users
- The Admin panel provides full visibility into correction history and suggestions
- Admins can add or remove words from the dictionary at any time

---

## 7. How to Run Evaluation

```bash
cd python
python evaluate.py --db-host localhost --db-user root --db-pass "" \
                   --db-name amharic_spell_checker \
                   --test-file ../evaluation/test_sentences.json \
                   --out ../evaluation/results.json
```
