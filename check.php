<?php
ini_set('display_errors', 0);
error_reporting(0);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/spell_checker.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Invalid request method'], JSON_UNESCAPED_UNICODE);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$text  = isset($input['text']) ? trim($input['text']) : '';

if ($text === '') {
    echo json_encode(['error' => 'ጽሑፍ አልተሰጠም።'], JSON_UNESCAPED_UNICODE);
    exit;
}

// ─────────────────────────────────────────
// 1. Try Python NLP engine
// ─────────────────────────────────────────
$pythonResult = callPythonEngine($text);

if ($pythonResult !== null && !empty($pythonResult['success'])) {
    $results      = $pythonResult['results'];
    $errorCount   = $pythonResult['error_count'];
    $correctCount = $pythonResult['correct_count'];
    $engine       = 'python';
} else {
    // ─────────────────────────────────────
    // 2. Fallback: PHP spell checker
    // ─────────────────────────────────────
    try {
        $checker      = new AmharicSpellChecker();
        $results      = $checker->checkText($text);
        $errorCount   = count(array_filter($results, fn($r) => !$r['correct']));
        $correctCount = count(array_filter($results, fn($r) =>  $r['correct']));
        $engine       = 'php';
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// Save history
try {
    $checker2  = new AmharicSpellChecker();
    $historyId = $checker2->saveHistory($text, $results);
} catch (Throwable $e) {
    $historyId = null;
}

echo json_encode([
    'success'       => true,
    'results'       => $results,
    'total_words'   => count($results),
    'correct_count' => $correctCount,
    'error_count'   => $errorCount,
    'history_id'    => $historyId,
    'engine'        => $engine,
], JSON_UNESCAPED_UNICODE);

// ─────────────────────────────────────────
// HELPER: Call Python engine
// ─────────────────────────────────────────
function callPythonEngine(string $text): ?array {
    $pythonBin = findPython();
    if ($pythonBin === null) return null;

    $script  = escapeshellarg(__DIR__ . '/python/nlp_engine.py');
    $textArg = escapeshellarg($text);
    $host    = escapeshellarg(DB_HOST);
    $user    = escapeshellarg(DB_USER);
    $pass    = escapeshellarg(DB_PASS);
    $name    = escapeshellarg(DB_NAME);

    $cmd    = "$pythonBin $script --text $textArg --db-host $host --db-user $user --db-pass $pass --db-name $name 2>&1";
    $output = shell_exec($cmd);
    if (!$output) return null;

    foreach (array_reverse(array_filter(array_map('trim', explode("\n", $output)))) as $line) {
        $decoded = json_decode($line, true);
        if (json_last_error() === JSON_ERROR_NONE && isset($decoded['success'])) {
            return $decoded;
        }
    }
    return null;
}

function findPython(): ?string {
    foreach (['python', 'python3', 'py'] as $bin) {
        $test = @shell_exec("$bin --version 2>&1");
        if ($test && preg_match('/Python\s+3\./i', $test)) return $bin;
    }
    return null;
}
?>
