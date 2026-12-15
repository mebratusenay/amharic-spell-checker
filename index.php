<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/spell_checker.php';

$auth = new Auth();

try {
    $checker = new AmharicSpellChecker();
    $stats   = $checker->getStats();
} catch (Throwable $e) {
    $stats = ['total_words' => 0, 'total_checks' => 0, 'total_errors' => 0];
}
?>
<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>የአማርኛ ፊደል ፈተሻ | Amharic Spell Checker</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Ethiopic:wght@400;700&display=swap" rel="stylesheet">
</head>
<body>

<!-- ===== HEADER ===== -->
<header>
    <div class="header-inner">
        <div class="logo">
            <span class="icon">🔤</span>
            <div>
                <h1>የአማርኛ ፊደል ፈተሻ</h1>
                <p>Amharic Spelling Checker — NLP Powered</p>
            </div>
        </div>
        <div class="header-nav" id="navUser">
            <a href="#" onclick="showModal('loginModal')">🔑 ግባ</a>
            <a href="#" onclick="showModal('registerModal')">📝 ተመዝገብ</a>
        </div>
    </div>
</header>

<!-- ===== GLOBAL ALERT ===== -->
<div id="globalAlert" class="alert" style="display:none;max-width:600px;margin:16px auto;"></div>

<!-- ===== MAIN ===== -->
<div class="main-container">

    <!-- Stats Row -->
    <div class="info-grid">
        <div class="info-card">
            <h3>📚 የቃላት ዳታቤዝ</h3>
            <p>ስርዓቱ <strong><?= number_format($stats['total_words']) ?></strong> አማርኛ ቃላት ይዟል። ቃላቱ ከአማርኛ መዝገበ ቃላት፣ ጋዜጦች እና ትምህርታዊ ሰነዶች የተሰበሰቡ ናቸው።</p>
        </div>
        <div class="info-card">
            <h3>🔍 ጠቅላላ ፍተሻዎች</h3>
            <p>እስካሁን <strong><?= number_format($stats['total_checks']) ?></strong> ፍተሻ ተካሂዷል። <strong><?= number_format($stats['total_errors']) ?></strong> ስህተቶች ተገኝተዋል።</p>
        </div>
        <div class="info-card">
            <h3>🤖 NLP Algorithms</h3>
            <p><strong>Levenshtein Distance</strong> + <strong>N-Gram Language Model</strong> — ለስህተት ቃላት ትክክለኛ ጥቆማ ይሰጣሉ።</p>
        </div>
        <div class="info-card">
            <h3>✍️ Text Normalization</h3>
            <p>ተመሳሳይ ድምፅ ያላቸው የተለያዩ ፊደላት (ሐ→ሀ፣ ሠ→ሰ፣ ፀ→ጸ) ተስተካክለው ይፈተሻሉ።</p>
        </div>
    </div>
    <!-- Checker Card -->
    <div class="checker-card">
        <h2>✍️ አማርኛ ጽሑፍ ያስገቡ</h2>
        <textarea
            id="inputText"
            class="text-input-area"
            placeholder="እዚህ አማርኛ ጽሑፍ ይጻፉ... ለምሳሌ: ሰዉ ቤቱ ሄደ ምድብ ጠጣ"
        ></textarea>

        <div class="btn-row">
            <button class="btn-primary" id="checkBtn">
                <span>🔍</span> ፍተሻ አካሂድ
            </button>
            <button class="btn-secondary" id="clearBtn">
                🗑️ አጽዳ
            </button>
        </div>

        <!-- Inline error panel — stays visible until next check -->
        <div id="checkError" style="display:none;" class="alert alert-error" role="alert"></div>

        <div class="spinner" id="spinner"></div>
    </div>

    <!-- Results Section -->
    <div class="result-section" id="resultSection">
        <div class="result-header">
            <h3>📊 የፍተሻ ውጤት</h3>
            <div class="stats-badges">
                <span class="badge badge-total" id="totalWords">0 ቃላት</span>
                <span class="badge badge-ok" id="correctCount">0 ትክክል</span>
                <span class="badge badge-error" id="errorCount">0 ስህተት</span>
            </div>
        </div>

        <!-- Highlighted Text -->
        <div class="result-text" id="resultText"></div>

        <!-- Detail Table -->
        <table class="detail-table" style="margin-top:20px;">
            <thead>
                <tr>
                    <th>#</th>
                    <th>ቃል</th>
                    <th>ሁኔታ</th>
                    <th>ጥቆማ (ጠቅ ያድርጉ ለመቀየር)</th>
                </tr>
            </thead>
            <tbody id="detailTableBody"></tbody>
        </table>
    </div>

    <!-- Feedback -->
    <div class="checker-card">
        <h2>💬 አስተያየት ይስጡ</h2>
        <form id="feedbackForm">
            <textarea
                id="feedbackMsg"
                class="text-input-area"
                style="min-height:80px;"
                placeholder="ስለ ስርዓቱ አስተያየትዎን ያካፍሉ..."
            ></textarea>
            <div class="btn-row">
                <button type="submit" class="btn-primary">📨 ላክ</button>
            </div>
        </form>
    </div>

</div><!-- /main-container -->

<!-- ===== FOOTER ===== -->
<footer>
    <p>🎓 ITec4121 – Artificial Intelligence | Amharic Spelling Checker Using NLP &copy; <?= date('Y') ?></p>
</footer>

<!-- ===== LOGIN MODAL ===== -->
<div class="modal-overlay" id="loginModal">
    <div class="modal">
        <button class="modal-close" onclick="hideModal('loginModal')">✕</button>
        <h2>🔑 ግባ</h2>
        <div id="loginAlert" class="alert" style="display:none;"></div>
        <div class="form-group">
            <label>ኢሜይል</label>
            <input type="email" id="loginEmail" placeholder="email@example.com">
        </div>
        <div class="form-group">
            <label>የይለፍ ቃል</label>
            <input type="password" id="loginPassword" placeholder="••••••••">
        </div>
        <button class="form-submit" onclick="login()">ግባ</button>
        <div class="form-toggle">
            አካውንት የለዎትም? <a href="#" onclick="hideModal('loginModal');showModal('registerModal')">ተመዝገቡ</a>
        </div>
    </div>
</div>

<!-- ===== REGISTER MODAL ===== -->
<div class="modal-overlay" id="registerModal">
    <div class="modal">
        <button class="modal-close" onclick="hideModal('registerModal')">✕</button>
        <h2>📝 ተመዝገቡ</h2>
        <div id="registerAlert" class="alert" style="display:none;"></div>
        <div class="form-group">
            <label>ስም</label>
            <input type="text" id="regUsername" placeholder="ስምዎ">
        </div>
        <div class="form-group">
            <label>ኢሜይል</label>
            <input type="email" id="regEmail" placeholder="email@example.com">
        </div>
        <div class="form-group">
            <label>የይለፍ ቃል</label>
            <input type="password" id="regPassword" placeholder="••••••••">
        </div>
        <button class="form-submit" onclick="register()">ተመዝገብ</button>
        <div class="form-toggle">
            አካውንት አለዎት? <a href="#" onclick="hideModal('registerModal');showModal('loginModal')">ይግቡ</a>
        </div>
    </div>
</div>

<script src="assets/js/app.js"></script>
</body>
</html>
