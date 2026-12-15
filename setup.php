<?php
/**
 * One-time setup / repair script.
 * Visit: http://localhost/AI/amharic-spell-checker/setup.php
 * ⚠️  DELETE this file after running it.
 */
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/config/db.php';

echo '<!DOCTYPE html><html><head><meta charset="utf-8">
<style>body{font-family:sans-serif;max-width:700px;margin:40px auto;padding:20px}
.ok{color:green}.err{color:red}.warn{color:orange}
pre{background:#f4f4f4;padding:12px;border-radius:6px;word-break:break-all}
</style></head><body>';

echo '<h2>🔧 Amharic Spell Checker — Setup</h2>';

try {
    $conn = getDBConnection();
    echo '<p class="ok">✅ Database connected successfully.</p>';
} catch (Throwable $e) {
    echo '<p class="err">❌ DB connection failed: ' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '<p>Make sure XAMPP MySQL is running and the database <strong>amharic_spell_checker</strong> exists.</p>';
    echo '</body></html>';
    exit;
}

// ---- Reset admin user with a live-generated hash ----
$password = 'password';
$hash     = password_hash($password, PASSWORD_DEFAULT);

$conn->query("DELETE FROM users WHERE email = 'admin@asc.com'");
$stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'admin')");
$email = 'admin@asc.com';
$uname = 'admin';
$stmt->bind_param("sss", $uname, $email, $hash);

if ($stmt->execute()) {
    echo '<p class="ok">✅ Admin user created.</p>';
    echo '<p><strong>Email:</strong> admin@asc.com<br><strong>Password:</strong> password</p>';
    echo '<p><strong>Hash (for database.sql):</strong><br><pre>' . htmlspecialchars($hash) . '</pre></p>';
} else {
    echo '<p class="err">❌ Failed to create admin: ' . $conn->error . '</p>';
}

// Verify hash works
echo '<p><strong>Hash verify test:</strong> ';
echo password_verify($password, $hash)
    ? '<span class="ok">✅ PASS</span>'
    : '<span class="err">❌ FAIL</span>';
echo '</p>';

// ---- Check word count ----
$wordCount = $conn->query("SELECT COUNT(*) as c FROM words")->fetch_assoc()['c'];
echo '<p><strong>Words in dictionary:</strong> ' . $wordCount . '</p>';
if ($wordCount == 0) {
    echo '<p class="warn">⚠️ Dictionary is empty! Import database.sql via phpMyAdmin.</p>';
}

// ---- Quick spell check test ----
echo '<hr><h3>🧪 Spell Check Test</h3>';
require_once __DIR__ . '/includes/spell_checker.php';
try {
    $checker = new AmharicSpellChecker();
    $results = $checker->checkText('ሰው ቤት ሰዉ ምድብ');
    echo '<p class="ok">✅ Spell checker works.</p>';
    echo '<table border="1" cellpadding="6" style="border-collapse:collapse">';
    echo '<tr><th>ቃል</th><th>ሁኔታ</th><th>ጥቆማ</th></tr>';
    foreach ($results as $r) {
        $status = $r['correct'] ? '<span class="ok">✅</span>' : '<span class="err">❌</span>';
        $sugg   = implode(', ', $r['suggestions']);
        echo '<tr><td>' . htmlspecialchars($r['word']) . '</td><td>' . $status . '</td><td>' . htmlspecialchars($sugg) . '</td></tr>';
    }
    echo '</table>';
} catch (Throwable $e) {
    echo '<p class="err">❌ Spell check error: ' . htmlspecialchars($e->getMessage()) . '</p>';
}

echo '<hr>';
echo '<p class="err"><strong>⚠️ Delete setup.php after you are done!</strong></p>';
echo '<p><a href="index.php">→ Go to main page</a></p>';
echo '</body></html>';
?>
