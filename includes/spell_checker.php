<?php
require_once __DIR__ . '/../config/db.php';

class AmharicSpellChecker {

    private $conn;
    private $dictionary = [];   // word => frequency
    private $bigrams    = [];   // bigram => count  (N-Gram model)

    public function __construct() {
        $this->conn = getDBConnection();
        $this->loadDictionary();
        $this->buildBigrams();
    }

    // ================================================================
    // 1. LOAD DICTIONARY
    // ================================================================
    private function loadDictionary() {
        $result = $this->conn->query("SELECT amharic_word, frequency FROM words");
        if (!$result) return;
        while ($row = $result->fetch_assoc()) {
            $this->dictionary[$row['amharic_word']] = (int)$row['frequency'];
        }
    }

    // ================================================================
    // 2. BUILD BIGRAM MODEL (N-Gram — from check_history corpus)
    // ================================================================
    private function buildBigrams() {
        $result = $this->conn->query("SELECT original_text FROM check_history LIMIT 500");
        if (!$result) return;
        while ($row = $result->fetch_assoc()) {
            $words = $this->tokenize($row['original_text']);
            for ($i = 0; $i < count($words) - 1; $i++) {
                $bg = $words[$i] . '|' . $words[$i + 1];
                $this->bigrams[$bg] = ($this->bigrams[$bg] ?? 0) + 1;
            }
        }
    }

    // ================================================================
    // 3. MAIN CHECK FUNCTION
    // ================================================================
    public function checkText($text) {
        // Step 1: Normalize
        $text  = $this->normalize($text);
        // Step 2: Tokenize
        $words   = $this->tokenize($text);
        $results = [];

        foreach ($words as $i => $word) {
            $word = trim($word);
            if ($word === '') continue;

            if ($this->isCorrect($word)) {
                $results[] = [
                    'word'        => $word,
                    'correct'     => true,
                    'suggestions' => [],
                    'method'      => 'dictionary'
                ];
            } else {
                // Get suggestions: Levenshtein + N-Gram re-ranking
                $prevWord    = $i > 0 ? ($results[$i-1]['word'] ?? '') : '';
                $suggestions = $this->getSuggestions($word, $prevWord);
                $results[] = [
                    'word'        => $word,
                    'correct'     => false,
                    'suggestions' => $suggestions,
                    'method'      => 'nlp'
                ];
                $this->saveCorrection($word, $suggestions[0] ?? '');
            }
        }
        return $results;
    }

    // ================================================================
    // 4. NORMALIZE (proposal: text cleaning + normalization)
    // ================================================================
    public function normalize($text) {
        // Normalize common Amharic character variants (same sound, different form)
        $map = [
            // ሀ variants → ሀ
            'ሐ' => 'ሀ', 'ሓ' => 'ሃ', 'ሔ' => 'ሄ', 'ሕ' => 'ሀ', 'ሖ' => 'ሆ',
            // አ variants
            'ዐ' => 'አ', 'ዑ' => 'ኡ', 'ዒ' => 'ኢ', 'ዓ' => 'አ', 'ዔ' => 'ኤ', 'ዕ' => 'እ', 'ዖ' => 'ኦ',
            // ሠ → ሰ
            'ሠ' => 'ሰ', 'ሡ' => 'ሱ', 'ሢ' => 'ሲ', 'ሣ' => 'ሳ', 'ሤ' => 'ሴ', 'ሥ' => 'ስ', 'ሦ' => 'ሶ',
            // ፀ → ጸ
            'ፀ' => 'ጸ', 'ፁ' => 'ጹ', 'ፂ' => 'ጺ', 'ፃ' => 'ጻ', 'ፄ' => 'ጼ', 'ፅ' => 'ጽ', 'ፆ' => 'ጾ',
        ];
        return strtr($text, $map);
    }

    // ================================================================
    // 5. TOKENIZE
    // ================================================================
    public function tokenize($text) {
        // Split on Amharic punctuation and whitespace
        $text = preg_replace('/[።፣፤፥፦፧፨!\?\.\,\:\;\s]+/u', ' ', $text);
        $words = explode(' ', trim($text));
        return array_filter($words, fn($w) => $w !== '');
    }

    // ================================================================
    // 6. DICTIONARY LOOKUP
    // ================================================================
    private function isCorrect($word) {
        return isset($this->dictionary[$word]);
    }

    // ================================================================
    // 7. SUGGESTIONS: Levenshtein + N-Gram re-ranking
    // ================================================================
    public function getSuggestions($word, $prevWord = '', $limit = 5) {
        $scored = [];

        // 7a. Check DB approved suggestions first
        $stmt = $this->conn->prepare(
            "SELECT correct_word FROM word_suggestions
             WHERE wrong_word = ? AND approved = 1
             ORDER BY frequency DESC LIMIT 3"
        );
        $stmt->bind_param("s", $word);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $scored[] = ['word' => $row['correct_word'], 'score' => 0.0];
        }

        // 7b. Levenshtein distance against dictionary
        foreach ($this->dictionary as $dictWord => $freq) {
            $dist = $this->levenshteinAmharic($word, $dictWord);
            if ($dist <= 2) {
                // Lower score = better: normalize by length
                $score = $dist - log(max($freq, 1)) * 0.1;

                // 7c. N-Gram boost: if prevWord + dictWord is a known bigram, lower score
                if ($prevWord !== '') {
                    $bg = $prevWord . '|' . $dictWord;
                    if (isset($this->bigrams[$bg])) {
                        $score -= $this->bigrams[$bg] * 0.2;
                    }
                }
                $scored[] = ['word' => $dictWord, 'score' => $score];
            }
        }

        // Sort by score ascending (best first)
        usort($scored, fn($a, $b) => $a['score'] <=> $b['score']);

        // De-duplicate
        $seen   = [];
        $unique = [];
        foreach ($scored as $item) {
            if (!in_array($item['word'], $seen)) {
                $seen[]   = $item['word'];
                $unique[] = $item['word'];
            }
        }

        return array_values(array_slice($unique, 0, $limit));
    }

    // ================================================================
    // 8. LEVENSHTEIN DISTANCE (UTF-8 / Ethiopic)
    // ================================================================
    private function levenshteinAmharic($s1, $s2) {
        $a1   = $this->mbStrSplit($s1);
        $a2   = $this->mbStrSplit($s2);
        $len1 = count($a1);
        $len2 = count($a2);

        // Early exit for large distance
        if (abs($len1 - $len2) > 3) return 99;

        $dp = [];
        for ($i = 0; $i <= $len1; $i++) $dp[$i][0] = $i;
        for ($j = 0; $j <= $len2; $j++) $dp[0][$j] = $j;

        for ($i = 1; $i <= $len1; $i++) {
            for ($j = 1; $j <= $len2; $j++) {
                $cost      = ($a1[$i-1] === $a2[$j-1]) ? 0 : 1;
                $dp[$i][$j] = min(
                    $dp[$i-1][$j]   + 1,
                    $dp[$i][$j-1]   + 1,
                    $dp[$i-1][$j-1] + $cost
                );
            }
        }
        return $dp[$len1][$len2];
    }

    private function mbStrSplit($str) {
        preg_match_all('/./u', $str, $m);
        return $m[0];
    }

    // ================================================================
    // 9. SAVE CORRECTION
    // ================================================================
    private function saveCorrection($wrongWord, $suggestedWord) {
        if ($suggestedWord === '') return;
        $userId = $_SESSION['user_id'] ?? null;

        $stmt = $this->conn->prepare(
            "INSERT INTO corrections (wrong_word, suggested_word, user_id) VALUES (?, ?, ?)"
        );
        $stmt->bind_param("ssi", $wrongWord, $suggestedWord, $userId);
        $stmt->execute();

        // Upsert word_suggestions frequency
        $chk = $this->conn->prepare(
            "SELECT id FROM word_suggestions WHERE wrong_word = ? AND correct_word = ?"
        );
        $chk->bind_param("ss", $wrongWord, $suggestedWord);
        $chk->execute();
        if ($chk->get_result()->num_rows > 0) {
            $upd = $this->conn->prepare(
                "UPDATE word_suggestions SET frequency = frequency + 1 WHERE wrong_word = ? AND correct_word = ?"
            );
            $upd->bind_param("ss", $wrongWord, $suggestedWord);
            $upd->execute();
        } else {
            $ins = $this->conn->prepare(
                "INSERT INTO word_suggestions (wrong_word, correct_word, frequency, approved) VALUES (?, ?, 1, 0)"
            );
            $ins->bind_param("ss", $wrongWord, $suggestedWord);
            $ins->execute();
        }
    }

    // ================================================================
    // 10. SAVE HISTORY
    // ================================================================
    public function saveHistory($text, $results) {
        $userId     = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
        $errorCount = count(array_filter($results, fn($r) => !$r['correct']));

        $resultJson = json_encode($results, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
        if (!$resultJson) $resultJson = '[]';

        $stmt = $this->conn->prepare(
            "INSERT INTO check_history (user_id, original_text, result, error_count) VALUES (?, ?, ?, ?)"
        );
        if ($userId === null) {
            $stmt->bind_param("sssi", $userId, $text, $resultJson, $errorCount);
        } else {
            $stmt->bind_param("issi", $userId, $text, $resultJson, $errorCount);
        }
        $stmt->execute();
        return $this->conn->insert_id;
    }

    // ================================================================
    // 11. STATISTICS
    // ================================================================
    public function getStats() {
        $tw = $this->conn->query("SELECT COUNT(*) as c FROM words")->fetch_assoc()['c']          ?? 0;
        $tc = $this->conn->query("SELECT COUNT(*) as c FROM check_history")->fetch_assoc()['c']  ?? 0;
        $te = $this->conn->query("SELECT SUM(error_count) as c FROM check_history")->fetch_assoc()['c'] ?? 0;
        return ['total_words' => $tw, 'total_checks' => $tc, 'total_errors' => $te];
    }
}
?>
