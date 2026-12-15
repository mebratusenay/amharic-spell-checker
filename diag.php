<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
echo '<pre>';

echo "=== PHP VERSION ===\n";
echo PHP_VERSION . "\n\n";

echo "=== DB CONNECTION ===\n";
try {
    require_once __DIR__ . '/config/db.php';
    $conn = getDBConnection();
    echo "Connected OK\n\n";
} catch (Throwable $e) {
    echo "FAILED: " . $e->getMessage() . "\n\n";
    exit;
}

echo "=== WORD COUNT ===\n";
$r = $conn->query("SELECT COUNT(*) as c FROM words");
echo ($r ? $r->fetch_assoc()['c'] : "Query failed: " . $conn->error) . " words\n\n";

echo "=== SPELL CHECKER CLASS LOAD ===\n";
try {
    require_once __DIR__ . '/includes/spell_checker.php';
    echo "Class loaded OK\n\n";
} catch (Throwable $e) {
    echo "FAILED: " . $e->getMessage() . "\n\n";
    exit;
}

echo "=== SPELL CHECKER INSTANTIATE ===\n";
try {
    $checker = new AmharicSpellChecker();
    echo "Instance created OK\n\n";
} catch (Throwable $e) {
    echo "FAILED: " . $e->getMessage() . "\n\n";
    exit;
}

echo "=== checkText('ሰዉ ቤቱ ሄደ') ===\n";
try {
    $res = $checker->checkText('ሰዉ ቤቱ ሄደ');
    print_r($res);
} catch (Throwable $e) {
    echo "FAILED: " . $e->getMessage() . "\n";
}

echo "\n=== saveHistory TEST ===\n";
try {
    $id = $checker->saveHistory('ሰዉ ቤቱ ሄደ', [['word'=>'ሰዉ','correct'=>false,'suggestions'=>['ሰው']]]);
    echo "saveHistory OK, id=$id\n";
} catch (Throwable $e) {
    echo "FAILED: " . $e->getMessage() . "\n";
}

echo "\n=== DONE ===\n";
echo '</pre>';
?>
