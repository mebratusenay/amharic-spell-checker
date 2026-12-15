#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Evaluation Script
=================
Measures spell-checker accuracy on 200 intentionally-corrupted sentences.
Compares:
  - Baseline: exact dictionary lookup (no suggestions)
  - Our model: edit distance + n-gram re-ranking

Outputs JSON report to evaluation/results.json and prints summary.

Usage:
  python evaluate.py [--db-host localhost] [--db-user root]
                     [--db-pass ""] [--db-name amharic_spell_checker]
                     [--test-file ../evaluation/test_sentences.json]
"""

import argparse
import json
import sys
import os

# Allow importing nlp_engine from same folder
sys.path.insert(0, os.path.dirname(__file__))
import nlp_engine


def load_test_data(path: str) -> list:
    """
    JSON format:
    [
      {"original": "ሰው ቤት ሄደ", "corrupted": "ሰዉ ቤቲ ሄደ",
       "expected_corrections": {"ሰዉ": "ሰው", "ቤቲ": "ቤት"}},
      ...
    ]
    """
    with open(path, encoding='utf-8') as f:
        return json.load(f)


def baseline_check(word: str, dictionary: dict) -> dict:
    """Baseline: flag if not in dictionary, no suggestions."""
    correct = word in dictionary
    return {'word': word, 'correct': correct, 'suggestions': []}


def evaluate(test_data, dictionary, bigrams, approved):
    model_tp = model_fp = model_fn = 0
    base_tp  = base_fp  = base_fn  = 0

    model_top1_correct = 0
    total_errors = 0
    details = []

    for item in test_data:
        corrupted  = item['corrupted']
        expected   = item.get('expected_corrections', {})

        # --- Our model ---
        model_results = nlp_engine.check_text(corrupted, dictionary, bigrams, approved)

        # --- Baseline ---
        words = nlp_engine.tokenize(nlp_engine.normalize(corrupted))
        base_results = [baseline_check(w, dictionary) for w in words]

        row_detail = {'corrupted': corrupted, 'words': []}

        for r in model_results:
            w = r['word']
            is_error_word = w in expected          # truly misspelled
            detected = not r['correct']            # model says error

            if is_error_word:
                total_errors += 1
                if detected:
                    model_tp += 1                  # correctly flagged
                    if r['suggestions'] and r['suggestions'][0] == expected[w]:
                        model_top1_correct += 1
                else:
                    model_fn += 1                  # missed
            else:
                if detected:
                    model_fp += 1                  # false alarm
                # else true negative — correct word, correctly accepted

            row_detail['words'].append({
                'word': w,
                'is_error': is_error_word,
                'expected': expected.get(w, ''),
                'model_detected': detected,
                'top1': r['suggestions'][0] if r['suggestions'] else '',
            })

        # Baseline stats (detection only, no suggestions)
        for r in base_results:
            w = r['word']
            is_error_word = w in expected
            detected = not r['correct']
            if is_error_word:
                if detected: base_tp += 1
                else:         base_fn += 1
            else:
                if detected:  base_fp += 1

        details.append(row_detail)

    def metrics(tp, fp, fn):
        precision = tp / (tp + fp) if (tp + fp) > 0 else 0
        recall    = tp / (tp + fn) if (tp + fn) > 0 else 0
        f1        = 2 * precision * recall / (precision + recall) if (precision + recall) > 0 else 0
        return {'precision': round(precision, 4),
                'recall':    round(recall,    4),
                'f1':        round(f1,        4),
                'tp': tp, 'fp': fp, 'fn': fn}

    top1_acc = model_top1_correct / total_errors if total_errors > 0 else 0

    report = {
        'total_sentences': len(test_data),
        'total_error_words': total_errors,
        'model': {**metrics(model_tp, model_fp, model_fn),
                  'top1_correction_accuracy': round(top1_acc, 4)},
        'baseline': metrics(base_tp, base_fp, base_fn),
        'details': details,
    }
    return report


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('--db-host',   default='localhost')
    parser.add_argument('--db-user',   default='root')
    parser.add_argument('--db-pass',   default='')
    parser.add_argument('--db-name',   default='amharic_spell_checker')
    parser.add_argument('--test-file', default='../evaluation/test_sentences.json')
    parser.add_argument('--out',       default='../evaluation/results.json')
    args = parser.parse_args()

    db     = nlp_engine.get_db(args.db_host, args.db_user, args.db_pass, args.db_name)
    cursor = db.cursor()
    dictionary = nlp_engine.load_dictionary(cursor)
    bigrams    = nlp_engine.load_bigrams(cursor)
    approved   = nlp_engine.load_approved(cursor)
    cursor.close(); db.close()

    test_data = load_test_data(args.test_file)
    report    = evaluate(test_data, dictionary, bigrams, approved)

    with open(args.out, 'w', encoding='utf-8') as f:
        json.dump(report, f, ensure_ascii=False, indent=2)

    # Human-readable summary
    m = report['model']
    b = report['baseline']
    print(f"\n{'='*55}")
    print(f"  Amharic Spell Checker — Evaluation Report")
    print(f"{'='*55}")
    print(f"  Sentences tested : {report['total_sentences']}")
    print(f"  Error words      : {report['total_error_words']}")
    print(f"\n  {'Metric':<22} {'Our Model':>12} {'Baseline':>12}")
    print(f"  {'-'*46}")
    print(f"  {'Precision':<22} {m['precision']:>12.4f} {b['precision']:>12.4f}")
    print(f"  {'Recall':<22} {m['recall']:>12.4f} {b['recall']:>12.4f}")
    print(f"  {'F1 Score':<22} {m['f1']:>12.4f} {b['f1']:>12.4f}")
    print(f"  {'Top-1 Correction Acc.':<22} {m['top1_correction_accuracy']:>12.4f} {'N/A':>12}")
    print(f"{'='*55}")
    print(f"  Full report saved to: {args.out}\n")


if __name__ == '__main__':
    main()
