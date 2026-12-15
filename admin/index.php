<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/spell_checker.php';

$auth = new Auth();
if (!$auth->isAdmin()) {
    header('Location: ../index.php');
    exit;
}

$conn    = getDBConnection();
$checker = new AmharicSpellChecker();
$stats   = $checker->getStats();

// Handle word add/delete/approve
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_word'])) {
        $word     = trim($_POST['word']);
        $root     = trim($_POST['root'] ?? $word);
        $category = $_POST['category'] ?? 'other';
        $userId   = $_SESSION['user_id'];
        $stmt = $conn->prepare(
            "INSERT IGNORE INTO words (amharic_word, root_word, category, added_by) VALUES (?, ?, ?, ?)"
        );
        $stmt->bind_param("sssi", $word, $root, $category, $userId);
        $stmt->execute();
        $message = $stmt->affected_rows > 0 ? '✅ ቃሉ ተጨምሯል!' : '⚠️ ቃሉ አስቀድሞ አለ።';
    }

    if (isset($_POST['delete_word'])) {
        $id   = (int)$_POST['word_id'];
        $conn->query("DELETE FROM words WHERE id = $id");
        $message = '🗑️ ቃሉ ተሰርዟል።';
    }

    if (isset($_POST['approve_suggestion'])) {
        $id = (int)$_POST['suggestion_id'];
        $conn->query("UPDATE word_suggestions SET approved = 1 WHERE id = $id");
        $message = '✅ ጥቆማው ጸድቋል።';
    }
}

$words       = $conn->query("SELECT * FROM words ORDER BY created_at DESC LIMIT 50");
$suggestions = $conn->query("SELECT * FROM word_suggestions WHERE approved = 0 ORDER BY frequency DESC LIMIT 20");
$history     = $conn->query("SELECT ch.*, u.username FROM check_history ch LEFT JOIN users u ON ch.user_id = u.id ORDER BY ch.created_at DESC LIMIT 20");
$users       = $conn->query("SELECT * FROM users ORDER BY created_at DESC");
$feedbacks   = $conn->query("SELECT f.*, u.username FROM feedback f LEFT JOIN users u ON f.user_id = u.id ORDER BY f.created_at DESC LIMIT 20");
?>
<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Amharic Spell Checker</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .admin-nav { background:#1a237e; padding:12px 24px; display:flex; justify-content:space-between; align-items:center; }
        .admin-nav h1 { color:#fff; font-size:1.2rem; margin:0; }
        .admin-nav a { color:#90caf9; text-decoration:none; margin-left:16px; }
        .tabs { display:flex; gap:4px; padding:16px 24px 0; background:#f5f5f5; border-bottom:2px solid #1a237e; }
        .tab-btn { padding:10px 20px; border:none; background:#e0e0e0; border-radius:6px 6px 0 0; cursor:pointer; font-size:0.95rem; }
        .tab-btn.active { background:#1a237e; color:#fff; }
        .tab-content { display:none; padding:24px; }
        .tab-content.active { display:block; }
        .stat-cards { display:grid; grid-template-columns:repeat(auto-fit,minmax(150px,1fr)); gap:16px; margin-bottom:24px; }
        .stat-card { background:#fff; border-radius:10px; padding:20px; text-align:center; box-shadow:0 2px 8px rgba(0,0,0,.1); }
        .stat-card .number { font-size:2rem; font-weight:bold; color:#1a237e; }
        .stat-card .label { color:#666; font-size:.9rem; }
        table { width:100%; border-collapse:collapse; background:#fff; border-radius:8px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,.08); }
        th { background:#1a237e; color:#fff; padding:10px 14px; text-align:left; }
        td { padding:10px 14px; border-bottom:1px solid #eee; }
        tr:hover td { background:#f0f4ff; }
        .btn { padding:6px 14px; border:none; border-radius:4px; cursor:pointer; font-size:.85rem; }
        .btn-danger { background:#e53935; color:#fff; }
        .btn-success { background:#43a047; color:#fff; }
        .form-row { display:flex; gap:10px; flex-wrap:wrap; margin-bottom:16px; align-items:flex-end; }
        .form-row input, .form-row select { padding:8px 12px; border:1px solid #ccc; border-radius:4px; font-size:.95rem; }
        .msg { padding:10px 16px; border-radius:6px; margin-bottom:16px; background:#e8f5e9; color:#2e7d32; font-weight:bold; }
    </style>
</head>
<body>
<div class="admin-nav">
    <h1>🛡️ Admin Dashboard — የአማርኛ ፊደል ፈተሻ</h1>
    <div>
        <a href="../index.php">🏠 ዋና ገጽ</a>
        <a href="../auth_handler.php?action=logout" onclick="fetch('../auth_handler.php?action=logout').then(()=>location.href='../index.php')">🚪 ውጣ</a>
    </div>
</div>

<div class="tabs">
    <button class="tab-btn active" onclick="showTab('stats')">📊 ስታቲስቲክስ</button>
    <button class="tab-btn" onclick="showTab('words')">📚 ቃላት</button>
    <button class="tab-btn" onclick="showTab('suggestions')">💡 ጥቆማዎች</button>
    <button class="tab-btn" onclick="showTab('history')">📋 ታሪክ</button>
    <button class="tab-btn" onclick="showTab('users')">👥 ተጠቃሚዎች</button>
    <button class="tab-btn" onclick="showTab('feedback')">💬 አስተያየቶች</button>
</div>

<?php if ($message): ?>
<div class="msg" style="margin:16px 24px;"><?= $message ?></div>
<?php endif; ?>

<!-- STATS -->
<div id="tab-stats" class="tab-content active">
    <div class="stat-cards">
        <div class="stat-card"><div class="number"><?= $stats['total_words'] ?></div><div class="label">📚 ጠቅላላ ቃላት</div></div>
        <div class="stat-card"><div class="number"><?= $stats['total_checks'] ?></div><div class="label">🔍 ጠቅላላ ፍተሻዎች</div></div>
        <div class="stat-card"><div class="number"><?= $stats['total_errors'] ?></div><div class="label">❌ ጠቅላላ ስህተቶች</div></div>
        <div class="stat-card"><div class="number"><?= $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'] ?></div><div class="label">👥 ተጠቃሚዎች</div></div>
    </div>
</div>

<!-- WORDS -->
<div id="tab-words" class="tab-content">
    <form method="POST" class="form-row">
        <input type="text" name="word" placeholder="አማርኛ ቃል" required>
        <input type="text" name="root" placeholder="ሥር ቃል (optional)">
        <select name="category">
            <option value="noun">ስም</option>
            <option value="verb">ግስ</option>
            <option value="adjective">ቅጽል</option>
            <option value="adverb">ተውሳከ ቃል</option>
            <option value="other">ሌላ</option>
        </select>
        <button class="btn btn-success" name="add_word">➕ ጨምር</button>
    </form>
    <table>
        <tr><th>#</th><th>ቃል</th><th>ሥር</th><th>ዓይነት</th><th>ብዛት</th><th>ቀን</th><th>ሰርዝ</th></tr>
        <?php while ($w = $words->fetch_assoc()): ?>
        <tr>
            <td><?= $w['id'] ?></td>
            <td><?= htmlspecialchars($w['amharic_word']) ?></td>
            <td><?= htmlspecialchars($w['root_word'] ?? '') ?></td>
            <td><?= $w['category'] ?></td>
            <td><?= $w['frequency'] ?></td>
            <td><?= $w['created_at'] ?></td>
            <td>
                <form method="POST" style="display:inline">
                    <input type="hidden" name="word_id" value="<?= $w['id'] ?>">
                    <button class="btn btn-danger" name="delete_word" onclick="return confirm('ሰርዝ?')">🗑️</button>
                </form>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>

<!-- SUGGESTIONS -->
<div id="tab-suggestions" class="tab-content">
    <table>
        <tr><th>#</th><th>ስህተት ቃል</th><th>ትክክለኛ ቃል</th><th>ብዛት</th><th>አጽድቅ</th></tr>
        <?php while ($s = $suggestions->fetch_assoc()): ?>
        <tr>
            <td><?= $s['id'] ?></td>
            <td><?= htmlspecialchars($s['wrong_word']) ?></td>
            <td><?= htmlspecialchars($s['correct_word']) ?></td>
            <td><?= $s['frequency'] ?></td>
            <td>
                <form method="POST" style="display:inline">
                    <input type="hidden" name="suggestion_id" value="<?= $s['id'] ?>">
                    <button class="btn btn-success" name="approve_suggestion">✅ አጽድቅ</button>
                </form>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>

<!-- HISTORY -->
<div id="tab-history" class="tab-content">
    <table>
        <tr><th>#</th><th>ተጠቃሚ</th><th>ጽሑፍ</th><th>ስህተት</th><th>ቀን</th></tr>
        <?php while ($h = $history->fetch_assoc()): ?>
        <tr>
            <td><?= $h['id'] ?></td>
            <td><?= htmlspecialchars($h['username'] ?? 'Guest') ?></td>
            <td><?= mb_substr(htmlspecialchars($h['original_text']), 0, 60) ?>...</td>
            <td><?= $h['error_count'] ?></td>
            <td><?= $h['created_at'] ?></td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>

<!-- USERS -->
<div id="tab-users" class="tab-content">
    <table>
        <tr><th>#</th><th>ስም</th><th>ኢሜይል</th><th>ሚና</th><th>ቀን</th></tr>
        <?php while ($u = $users->fetch_assoc()): ?>
        <tr>
            <td><?= $u['id'] ?></td>
            <td><?= htmlspecialchars($u['username']) ?></td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td><span style="background:<?= $u['role']==='admin'?'#1a237e':'#43a047' ?>;color:#fff;padding:2px 8px;border-radius:10px;"><?= $u['role'] ?></span></td>
            <td><?= $u['created_at'] ?></td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>

<!-- FEEDBACK -->
<div id="tab-feedback" class="tab-content">
    <table>
        <tr><th>#</th><th>ተጠቃሚ</th><th>አስተያየት</th><th>ቀን</th></tr>
        <?php while ($f = $feedbacks->fetch_assoc()): ?>
        <tr>
            <td><?= $f['id'] ?></td>
            <td><?= htmlspecialchars($f['username'] ?? 'Guest') ?></td>
            <td><?= htmlspecialchars($f['message']) ?></td>
            <td><?= $f['created_at'] ?></td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>

<script>
function showTab(name) {
    document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-' + name).classList.add('active');
    event.target.classList.add('active');
}
</script>
</body>
</html>
