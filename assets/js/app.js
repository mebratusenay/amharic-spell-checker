// ============================================
// Amharic Spell Checker - Frontend JS
// ============================================

document.addEventListener('DOMContentLoaded', function () {

    // ---- Auth State ----
    checkAuthState();

    // ---- Check Button ----
    const checkBtn = document.getElementById('checkBtn');
    if (checkBtn) {
        checkBtn.addEventListener('click', runSpellCheck);
    }

    // ---- Clear Button ----
    const clearBtn = document.getElementById('clearBtn');
    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            document.getElementById('inputText').value = '';
            document.getElementById('resultSection').classList.remove('show');
            const ep = document.getElementById('checkError');
            if (ep) ep.style.display = 'none';
        });
    }

    // ---- Feedback Form ----
    const feedbackForm = document.getElementById('feedbackForm');
    if (feedbackForm) {
        feedbackForm.addEventListener('submit', submitFeedback);
    }
});

// ============================================
// Spell Check
// ============================================
async function runSpellCheck() {
    const text = document.getElementById('inputText').value.trim();
    if (!text) {
        showCheckError('ጽሑፍ ያስገቡ! — Please enter some text.');
        return;
    }

    const spinner   = document.getElementById('spinner');
    const resultSec = document.getElementById('resultSection');
    const checkBtn  = document.getElementById('checkBtn');
    const errorPanel = document.getElementById('checkError');

    // Reset state
    checkBtn.disabled = true;
    spinner.classList.add('show');
    resultSec.classList.remove('show');
    errorPanel.style.display = 'none';

    try {
        // Absolute path — works regardless of how index.php is accessed
        const checkUrl = window.location.origin + '/AI/amharic-spell-checker/check.php';
        const data = await sendXHR(checkUrl, { text });

        if (data.error) {
            showCheckError('❌ ' + data.error);
            return;
        }

        if (!data.success || !Array.isArray(data.results)) {
            showCheckError('❌ ያልተጠበቀ ምላሽ: ' + JSON.stringify(data).substring(0, 200));
            return;
        }

        displayResults(data, text);
        resultSec.classList.add('show');
        resultSec.scrollIntoView({ behavior: 'smooth', block: 'start' });

    } catch (networkErr) {
        // True network failure (server unreachable, CORS, etc.)
        showCheckError('🌐 ኔትወርክ ስህተት: ' + networkErr.message + '\n\nXAMPP Apache እና MySQL መጀመሩን ያረጋግጡ።');
    } finally {
        checkBtn.disabled = false;
        spinner.classList.remove('show');
    }
}

function showCheckError(msg) {
    const panel = document.getElementById('checkError');
    if (!panel) { alert(msg); return; }
    // Replace newlines with <br> for readability
    panel.innerHTML = msg.replace(/\n/g, '<br>');
    panel.style.display = 'block';
}

// ============================================
// XHR helper — avoids fetch/buffering issues on XAMPP
// ============================================
function sendXHR(url, payload) {
    return new Promise(function(resolve, reject) {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', url, true);
        xhr.setRequestHeader('Content-Type', 'application/json');
        xhr.timeout = 30000;
        xhr.onload = function() {
            const raw = xhr.responseText;
            if (!raw || raw.trim() === '') {
                reject(new Error('Server returned empty response (0 bytes). Check XAMPP Apache is running.'));
                return;
            }
            try {
                resolve(JSON.parse(raw));
            } catch(e) {
                reject(new Error('Invalid JSON from server: ' + raw.substring(0, 300)));
            }
        };
        xhr.onerror   = function() { reject(new Error('Network error — cannot reach server.')); };
        xhr.ontimeout = function() { reject(new Error('Request timed out after 30s.')); };
        xhr.send(JSON.stringify(payload));
    });
}

// ============================================
// Display Results
// ============================================
function displayResults(data, originalText) {
    // Badges
    document.getElementById('totalWords').textContent  = data.total_words  + ' ቃላት';
    document.getElementById('correctCount').textContent = data.correct_count + ' ትክክል';
    document.getElementById('errorCount').textContent   = data.error_count   + ' ስህተት';

    // Highlighted text
    let html = '';
    data.results.forEach(item => {
        if (item.correct) {
            html += `<span class="word-correct">${esc(item.word)}</span> `;
        } else {
            const tips = item.suggestions.length
                ? 'ጥቆማ: ' + item.suggestions.join('፣ ')
                : 'ምንም ጥቆማ የለም';
            html += `<span class="word-error" onclick="applySuggestion('${esc(item.word)}', '${esc(item.suggestions[0] || '')}')">
                        ${esc(item.word)}
                        <span class="tooltip">❌ ${tips}<br><small>ጠቅ ያድርጉ ለመቀየር</small></span>
                     </span> `;
        }
    });
    document.getElementById('resultText').innerHTML = html;

    // Detail table
    let tableHtml = '';
    data.results.forEach((item, i) => {
        const status = item.correct
            ? '<span style="color:#2e7d32;">✅ ትክክል</span>'
            : '<span style="color:#c62828;">❌ ስህተት</span>';
        const chips = item.suggestions.map(s =>
            `<span class="chip" onclick="replaceWord('${esc(item.word)}', '${esc(s)}')">${esc(s)}</span>`
        ).join('');
        tableHtml += `<tr>
            <td>${i + 1}</td>
            <td style="font-size:1.1rem;">${esc(item.word)}</td>
            <td>${status}</td>
            <td>${chips || '<span style="color:#999;">—</span>'}</td>
        </tr>`;
    });
    document.getElementById('detailTableBody').innerHTML = tableHtml;
}

// ============================================
// Apply Suggestion (replace word in textarea)
// ============================================
function applySuggestion(wrongWord, correctWord) {
    if (!correctWord) return;
    const ta = document.getElementById('inputText');
    ta.value = ta.value.split(' ').map(w => w === wrongWord ? correctWord : w).join(' ');
    runSpellCheck();
}

function replaceWord(wrongWord, correctWord) {
    applySuggestion(wrongWord, correctWord);
}

// ============================================
// Auth
// ============================================
async function checkAuthState() {
    try {
        const res  = await fetch('auth_handler.php?action=check');
        const data = await res.json();
        const navUser = document.getElementById('navUser');
        if (!navUser) return;

        if (data.logged_in) {
            navUser.innerHTML = `
                <span style="color:#fff;margin-right:8px;">👤 ${esc(data.user.username)}</span>
                ${data.is_admin ? '<a href="admin/index.php">🛡️ Admin</a>' : ''}
                <button onclick="logout()">🚪 ውጣ</button>
            `;
        } else {
            navUser.innerHTML = `
                <a href="#" onclick="showModal('loginModal')">🔑 ግባ</a>
                <a href="#" onclick="showModal('registerModal')">📝 ተመዝገብ</a>
            `;
        }
    } catch (e) {
        console.error(e);
    }
}

async function login() {
    const email    = document.getElementById('loginEmail').value;
    const password = document.getElementById('loginPassword').value;
    const alertEl  = document.getElementById('loginAlert');

    const form = new FormData();
    form.append('action', 'login');
    form.append('email', email);
    form.append('password', password);

    const res  = await fetch('auth_handler.php', { method: 'POST', body: form });
    const data = await res.json();

    if (data.success) {
        hideModal('loginModal');
        checkAuthState();
        showAlert('ስኬታማ ግቤት! ✅', 'success');
        if (data.role === 'admin') {
            setTimeout(() => window.location.href = 'admin/index.php', 1000);
        }
    } else {
        alertEl.textContent = data.message;
        alertEl.className   = 'alert alert-error';
        alertEl.style.display = 'block';
    }
}

async function register() {
    const username = document.getElementById('regUsername').value;
    const email    = document.getElementById('regEmail').value;
    const password = document.getElementById('regPassword').value;
    const alertEl  = document.getElementById('registerAlert');

    const form = new FormData();
    form.append('action', 'register');
    form.append('username', username);
    form.append('email', email);
    form.append('password', password);

    const res  = await fetch('auth_handler.php', { method: 'POST', body: form });
    const data = await res.json();

    if (data.success) {
        alertEl.textContent = 'ተመዝግቧል! አሁን ይግቡ ✅';
        alertEl.className   = 'alert alert-success';
        alertEl.style.display = 'block';
        setTimeout(() => { hideModal('registerModal'); showModal('loginModal'); }, 1500);
    } else {
        alertEl.textContent = data.message;
        alertEl.className   = 'alert alert-error';
        alertEl.style.display = 'block';
    }
}

async function logout() {
    await fetch('auth_handler.php?action=logout');
    checkAuthState();
    showAlert('ወጥተዋል! 👋', 'success');
}

// ============================================
// Feedback
// ============================================
async function submitFeedback(e) {
    e.preventDefault();
    const msg  = document.getElementById('feedbackMsg').value.trim();
    if (!msg) return;

    const form = new FormData();
    form.append('message', msg);

    const res  = await fetch('pages/feedback_handler.php', { method: 'POST', body: form });
    const data = await res.json();

    if (data.success) {
        showAlert('አስተያየትዎ ተልኳል! ✅', 'success');
        document.getElementById('feedbackMsg').value = '';
    }
}

// ============================================
// Modal helpers
// ============================================
function showModal(id) {
    document.getElementById(id).classList.add('show');
}

function hideModal(id) {
    document.getElementById(id).classList.remove('show');
}

// Close modal when clicking outside
document.addEventListener('click', function (e) {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.classList.remove('show');
    }
});

// ============================================
// Alert helper
// ============================================
function showAlert(msg, type) {
    const el = document.getElementById('globalAlert');
    if (!el) return;
    el.textContent = msg;
    el.className   = 'alert alert-' + type;
    el.style.display = 'block';
    setTimeout(() => el.style.display = 'none', 3000);
}

// ============================================
// Escape HTML
// ============================================
function esc(str) {
    if (!str) return '';
    return str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}
