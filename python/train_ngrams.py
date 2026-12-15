#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
N-Gram Trainer
==============
Reads corpus/amharic_corpus.txt, builds bigram counts,
and writes them to the MySQL `ngrams` table.

Usage:
  python train_ngrams.py [--db-host localhost] [--db-user root]
                         [--db-pass ""] [--db-name amharic_spell_checker]
                         [--corpus ../corpus/amharic_corpus.txt]
"""

import argparse
import re
import sys
import mysql.connector
from collections import Counter

AMHARIC_PUNCT = r'[።፣፤፥፦፧፨!\?\.\,\:\;\s\(\)\[\]\"\u0000-\u001F]+'


def tokenize(text: str) -> list:
    tokens = re.split(AMHARIC_PUNCT, text.strip())
    return [t for t in tokens if t]


def build_bigrams(corpus_path: str) -> Counter:
    bigrams = Counter()
    unigrams = Counter()
    total_lines = 0

    with open(corpus_path, encoding='utf-8') as f:
        for line in f:
            line = line.strip()
            if not line or line.startswith('#'):
                continue
            words = tokenize(line)
            if not words:
                continue
            total_lines += 1
            for w in words:
                unigrams[w] += 1
            for i in range(len(words) - 1):
                bigrams[(words[i], words[i+1])] += 1

    print(f"[train_ngrams] Lines processed: {total_lines}", file=sys.stderr)
    print(f"[train_ngrams] Unique unigrams: {len(unigrams)}", file=sys.stderr)
    print(f"[train_ngrams] Unique bigrams:  {len(bigrams)}", file=sys.stderr)
    return bigrams, unigrams


def save_to_db(bigrams, unigrams, host, user, password, database):
    db = mysql.connector.connect(
        host=host, user=user, password=password,
        database=database, charset='utf8mb4', use_unicode=True
    )
    cursor = db.cursor()

    # Upsert ngrams table
    upsert_sql = """
        INSERT INTO ngrams (word1, word2, count)
        VALUES (%s, %s, %s)
        ON DUPLICATE KEY UPDATE count = count + VALUES(count)
    """
    batch = [(w1, w2, cnt) for (w1, w2), cnt in bigrams.items()]
    cursor.executemany(upsert_sql, batch)

    # Also update word frequencies from corpus
    freq_sql = """
        INSERT INTO words (amharic_word, root_word, frequency)
        VALUES (%s, %s, %s)
        ON DUPLICATE KEY UPDATE frequency = frequency + VALUES(frequency)
    """
    freq_batch = [(w, w, cnt) for w, cnt in unigrams.items() if cnt >= 2]
    cursor.executemany(freq_sql, freq_batch)

    db.commit()
    print(f"[train_ngrams] Saved {len(batch)} bigrams to DB.", file=sys.stderr)
    print(f"[train_ngrams] Updated {len(freq_batch)} word frequencies.", file=sys.stderr)
    cursor.close()
    db.close()


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('--db-host',  default='localhost')
    parser.add_argument('--db-user',  default='root')
    parser.add_argument('--db-pass',  default='')
    parser.add_argument('--db-name',  default='amharic_spell_checker')
    parser.add_argument('--corpus',   default='../corpus/amharic_corpus.txt')
    args = parser.parse_args()

    bigrams, unigrams = build_bigrams(args.corpus)
    save_to_db(bigrams, unigrams, args.db_host, args.db_user, args.db_pass, args.db_name)
    print('{"success": true}')


if __name__ == '__main__':
    main()
