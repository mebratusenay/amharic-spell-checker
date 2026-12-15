#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Amharic Spell Checker — NLP Engine
====================================
ITec4121 – Artificial Intelligence
Algorithms:
  1. Edit Distance (Levenshtein) at Ethiopic fidel level
  2. Bigram N-Gram Language Model (stored in MySQL)
  3. Text Normalization (homophone fidel variants)

Responsible AI Note:
  ሀ/ሐ/ኀ, ሰ/ሠ, አ/ዐ, ጸ/ፀ are intentionally NOT collapsed
  because distinguishing them is the purpose of spell checking.
  Only clear encoding errors (same sound, same orthographic
  convention) are normalized via the SAFE_NORMALIZE map.

Usage (called by PHP via CLI):
  python nlp_engine.py --text "አማርኛ ጽሑፍ" --db-host localhost \
         --db-user root --db-pass "" --db-name amharic_spell_checker
"""

import sys
import json
import argparse
import re
import math
import mysql.connector


# ──────────────────────────────────────────────
# 1. NORMALIZATION MAP
#    Only safe, universally-agreed equivalences.
#    Does NOT merge ሀ/ሐ/ኀ or ሰ/ሠ or አ/ዐ or ጸ/ፀ
#    (Responsible AI requirement).
# ──────────────────────────────────────────────
SAFE_NORMALIZE = {
    # Geez numerals/punctuation kept as-is; only
    # a few encoding duplicates that are truly identical
    # in modern orthographic practice are mapped here.
    # (None by default — preserved for correctness)
}


def normalize(text: str) -> str:
    """Apply safe normalization only."""
    for src, dst in SAFE_NORMALIZE.items():
        text = text.replace(src, dst)
    return text


# ──────────────────────────────────────────────
# 2. TOKENIZER
# ──────────────────────────────────────────────
AMHARIC_PUNCT = r'[።፣፤፥፦፧፨!\?\.\,\:\;\s\(\)\[\]\"\']+'

def tokenize(text: str) -> list:
    """Split on Amharic punctuation and whitespace."""
    tokens = re.split(AMHARIC_PUNCT, text.strip())
    return [t for t in tokens if t]


# ──────────────────────────────────────────────
# 3. FIDEL-LEVEL EDIT DISTANCE (Levenshtein)
#    Uses grapheme clusters so each Ethiopic
#    syllable character counts as one unit.
# ──────────────────────────────────────────────
def fidel_split(word: str) -> list:
    """Split an Amharic string into individual fidel (grapheme) characters."""
    # Each Unicode code point in Ethiopic range is one fidel
    return list(word)


def levenshtein(s1: str, s2: str) -> int:
    """Edit distance between two Amharic words at fidel level."""
    a1 = fidel_split(s1)
    a2 = fidel_split(s2)
    n, m = len(a1), len(a2)

    # Early exit
    if abs(n - m) > 3:
        return 99

    # Standard DP
    dp = list(range(m + 1))
    for i in range(1, n + 1):
        prev = dp[:]
        dp[0] = i
        for j in range(1, m + 1):
            cost = 0 if a1[i-1] == a2[j-1] else 1
            dp[j] = min(dp[j] + 1, dp[j-1] + 1, prev[j-1] + cost)
    return dp[m]


# ──────────────────────────────────────────────
# 4. DATABASE CONNECTION
# ──────────────────────────────────────────────
def get_db(host, user, password, database):
    return mysql.connector.connect(
        host=host,
        user=user,
        password=password,
        database=database,
        charset='utf8mb4',
        use_unicode=True
    )


# ──────────────────────────────────────────────
# 5. LOAD DICTIONARY
# ──────────────────────────────────────────────
def load_dictionary(cursor) -> dict:
    """Returns {word: frequency}."""
    cursor.execute("SELECT amharic_word, frequency FROM words")
    return {row[0]: row[1] for row in cursor.fetchall()}


# ──────────────────────────────────────────────
# 6. LOAD BIGRAMS FROM MySQL
# ──────────────────────────────────────────────
def load_bigrams(cursor) -> dict:
    """Returns {w1+'|'+w2: count}."""
    cursor.execute("SELECT word1, word2, count FROM ngrams")
    bigrams = {}
    for w1, w2, count in cursor.fetchall():
        bigrams[f"{w1}|{w2}"] = count
    return bigrams


# ──────────────────────────────────────────────
# 7. LOAD APPROVED SUGGESTIONS
# ──────────────────────────────────────────────
def load_approved(cursor) -> dict:
    """Returns {wrong_word: [correct_word, ...]}."""
    cursor.execute(
        "SELECT wrong_word, correct_word FROM word_suggestions "
        "WHERE approved = 1 ORDER BY frequency DESC"
    )
    approved = {}
    for wrong, correct in cursor.fetchall():
        approved.setdefault(wrong, []).append(correct)
    return approved


# ──────────────────────────────────────────────
# 8. GET SUGGESTIONS
# ──────────────────────────────────────────────
def get_suggestions(word, prev_word, dictionary, bigrams, approved, limit=5):
    scored = []

    # 8a. Approved suggestions first (score = -10 → always top)
    for w in approved.get(word, []):
        scored.append((w, -10.0))

    # 8b. Edit distance ≤ 2 against full dictionary
    for dict_word, freq in dictionary.items():
        dist = levenshtein(word, dict_word)
        if dist <= 2:
            score = dist - math.log(max(freq, 1)) * 0.1

            # 8c. Bigram boost if prev_word + dict_word is known
            if prev_word:
                bg_key = f"{prev_word}|{dict_word}"
                if bg_key in bigrams:
                    score -= bigrams[bg_key] * 0.2

            scored.append((dict_word, score))

    # Sort by score ascending (best first)
    scored.sort(key=lambda x: x[1])

    # De-duplicate
    seen, unique = set(), []
    for w, _ in scored:
        if w not in seen:
            seen.add(w)
            unique.append(w)
        if len(unique) >= limit:
            break

    return unique


# ──────────────────────────────────────────────
# 9. MAIN CHECK FUNCTION
# ──────────────────────────────────────────────
def check_text(text, dictionary, bigrams, approved):
    text   = normalize(text)
    words  = tokenize(text)
    results = []
    prev_word = ''

    for word in words:
        word = word.strip()
        if not word:
            continue

        if word in dictionary:
            results.append({
                'word':        word,
                'correct':     True,
                'suggestions': [],
                'method':      'dictionary'
            })
        else:
            sugg = get_suggestions(word, prev_word, dictionary, bigrams, approved)
            results.append({
                'word':        word,
                'correct':     False,
                'suggestions': sugg,
                'method':      'nlp'
            })

        prev_word = word

    return results


# ──────────────────────────────────────────────
# 10. CLI ENTRY POINT
# ──────────────────────────────────────────────
def main():
    parser = argparse.ArgumentParser(description='Amharic NLP Spell Checker')
    parser.add_argument('--text',     required=True,                   help='Input text to check')
    parser.add_argument('--db-host',  default='localhost')
    parser.add_argument('--db-user',  default='root')
    parser.add_argument('--db-pass',  default='')
    parser.add_argument('--db-name',  default='amharic_spell_checker')
    args = parser.parse_args()

    try:
        db     = get_db(args.db_host, args.db_user, args.db_pass, args.db_name)
        cursor = db.cursor()

        dictionary = load_dictionary(cursor)
        bigrams    = load_bigrams(cursor)
        approved   = load_approved(cursor)

        results = check_text(args.text, dictionary, bigrams, approved)

        output = {
            'success':       True,
            'results':       results,
            'total_words':   len(results),
            'correct_count': sum(1 for r in results if r['correct']),
            'error_count':   sum(1 for r in results if not r['correct']),
        }
        print(json.dumps(output, ensure_ascii=False))

    except Exception as e:
        print(json.dumps({'success': False, 'error': str(e)}, ensure_ascii=False))
        sys.exit(1)
    finally:
        try:
            cursor.close()
            db.close()
        except Exception:
            pass


if __name__ == '__main__':
    main()
