<?php
declare(strict_types=1);

/**
 * Agrifert 2.0 — AI Farming Assistant.
 *
 * A chat-style page that talks to the Python FastAPI service behind the scenes.
 * Conversation history is stored per user (or per session for guests).
 */
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/ai-client.php';

$pageTitle = t('assistant_title');
$pageDescription = t('assistant_description');
$active = 'assistant';
$lang = current_lang();
$user = current_user();
$userId = ($user !== null) ? (int) $user['id'] : null;

// Default first message to guide the user.
$firstMessages = [
    'en' => 'Hello! I am the AgriFert farming assistant. Ask me about crops, fertilisers, irrigation, soil, pests or plant diseases.',
    'hi' => 'नमस्ते! मैं एग्रीमार्ट कृषि सहायक हूँ। फसल, खाद, सिंचाई, मिट्टी, कीट या पौधों के रोगों के बारे में कुछ भी पूछें।',
    'kn' => 'ನಮಸ್ಕಾರ! ನಾನು ಎಗ್ರಿಮಾರ್ಟ್ ಕೃಷಿ ಸಹಾಯಕ. ಬೆಳೆ, ಗೊಬ್ಬರ, ನೀರಾವರಿ, ಮಣ್ಣು, ಕೀಟ ಅಥವಾ ಸಸ್ಯ ರೋಗಗಳ ಬಗ್ಗೆ ಏನಾದರೂ ಕೇಳಿ.',
];

$flashes = take_flashes();

// Last assistant message (for persistence on reload).
$lastReply = null;
$lastReplyError = null;
$lastReplyProvider = null;
$lastReplyLatency = null;
$ready = ai_service_healthy();
$rateRemaining = ai_rate_remaining_chat($userId);
$canChat = $ready && $userId !== null;

if (isset($_POST['_token'], $_POST['ai_action'])) {
    if (!hash_equals($_SESSION['csrf'], $_POST['_token'])) {
        $lastReplyError = t('error_csrf');
    } elseif ($_POST['ai_action'] === 'clear') {
        ai_chat_clear($userId);
        $lastReply = ['reply' => t('assistant_cleared', [], $lang), 'provider' => 'local', 'mode' => 'local'];
    } elseif ($_POST['ai_action'] === 'ask' && $ready) {
        $msg = isset($_POST['ai_message']) && is_string($_POST['ai_message'])
            ? trim($_POST['ai_message'])
            : '';
        if ($msg === '') {
            $lastReplyError = t('assistant_type_a_message');
        } elseif (!ai_rate_limit_chat($userId)) {
            $lastReplyError = t('assistant_rate_limit');
        } else {
            $result = ai_chat($msg, $lang, $userId);
            if (!empty($result['reply'])) {
                $lastReply = [
                    'reply'      => $result['reply'],
                    'provider'   => $result['provider'] ?? 'local',
                    'mode'       => $result['mode'] ?? 'local',
                    'latency_ms' => (int) ($result['latency_ms'] ?? 0),
                    'disclaimer' => $result['disclaimer'] ?? '',
                    'products'   => isset($result['products']) && is_array($result['products']) ? $result['products'] : [],
                ];
            } else {
                $lastReplyError = $result['error'] ?? t('assistant_error');
            }
        }
    }
}

// Initial greeting if the conversation is empty.
$initialHistory = ai_chat_history($userId, 1);
$welcomeShown = count($initialHistory) === 0;

require __DIR__ . '/includes/header.php';
?>
<style>
.ai-banner {
    background: linear-gradient(135deg, #eef3ec 0%, #dfe9e1 100%);
    border: 1px solid #cdd9cf;
    border-radius: 16px;
    padding: 18px 22px;
    margin-bottom: 22px;
}
.ai-banner h2 {
    margin: 0 0 6px;
    font-family: "Times New Roman", Times, serif;
    font-size: 22px;
    color: #1f3a2e;
    letter-spacing: .2px;
}
.ai-banner p {
    margin: 0;
    font-size: 14.5px;
    line-height: 1.55;
    color: #2b3a2f;
}
.ai-banner .chips {
    margin-top: 12px;
    display: flex;
    flex-wrap: wrap;
    gap: 8px 10px;
}
.ai-banner .chip {
    background: #ffffff;
    border: 1px solid #cdd9cf;
    border-radius: 40px;
    padding: 5px 14px;
    font-size: 13.5px;
    color: #1f3a2e;
    text-decoration: none;
    transition: background .15s, border-color .15s;
    line-height: 1.4;
}
.ai-banner .chip:hover {
    background: #fff8ec;
    border-color: #a9bda7;
}
.ai-banner .chip strong {
    font-weight: 600;
}
.ai-card {
    border: 1px solid #cdd9cf;
    border-radius: 16px;
    background: #ffffff;
    overflow: hidden;
}
.ai-head {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px 18px;
    border-bottom: 1px solid #e4ebe2;
    background: #f4f8f3;
}
.ai-head .avatar {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background: #2f6b45;
    color: #f6f1e7;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    font-weight: 700;
    flex-shrink: 0;
}
.ai-head .who {
    font-size: 15.5px;
    line-height: 1.3;
}
.ai-head .who strong {
    font-weight: 700;
    color: #1f3a2e;
}
.ai-head .who small {
    color: #5b6b5f;
    font-size: 12.5px;
}
.ai-head .head-actions {
    margin-left: auto;
    display: flex;
    align-items: center;
    gap: 10px;
}
.ai-status {
    font-size: 12px;
    color: #5b6b5f;
    display: flex;
    align-items: center;
    gap: 6px;
}
.ai-status .dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #7aa586;
}
.ai-status .dot.off {
    background: #b2b2a8;
}
.msg-stack {
    height: 360px;
    overflow-y: auto;
    padding: 16px 18px;
    background: #fafaf6;
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.msg-stack .msg {
    max-width: 88%;
    padding: 10px 14px;
    border-radius: 14px;
    line-height: 1.5;
    font-size: 14.5px;
}
.msg.user {
    align-self: flex-end;
    background: #2f6b45;
    color: #f6f1e7;
    border-bottom-right-radius: 4px;
}
.msg.assistant {
    align-self: flex-start;
    background: #ffffff;
    border: 1px solid #d7e2d8;
    border-bottom-left-radius: 4px;
    color: #21301f;
}
.msg .meta {
    font-size: 11px;
    opacity: .7;
    margin-bottom: 4px;
    display: block;
}
.msg.assistant .disclaimer {
    margin-top: 8px;
    font-size: 12px;
    color: #5a6a52;
    border-top: 1px dashed #cfd9d1;
    padding-top: 6px;
}
.typing {
    align-self: flex-start;
    background: #eef3ec;
    border: 1px solid #d7e2d8;
    border-radius: 14px;
    border-bottom-left-radius: 4px;
    padding: 10px 14px;
    display: flex;
    gap: 5px;
    align-items: center;
}
.typing span {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #7aa586;
    animation: ai-bounce 1.1s infinite ease-in-out;
}
.typing span:nth-child(2) { animation-delay: .16s; }
.typing span:nth-child(3) { animation-delay: .32s; }
@keyframes ai-bounce {
    0%, 60%, 100% { transform: translateY(0); }
    30% { transform: translateY(-5px); }
}
.ai-input {
    display: flex;
    gap: 10px;
    padding: 12px 16px;
    background: #ffffff;
    border-top: 1px solid #e4ebe2;
}
.ai-input input {
    flex: 1;
    padding: 11px 14px;
    border: 1px solid #cdd9cf;
    border-radius: 40px;
    font-size: 14.5px;
    background: #fafaf6;
    color: #1c2a21;
    outline: none;
}
.ai-input input:focus {
    border-color: #2f6b45;
    background: #fff;
    box-shadow: 0 0 0 3px rgba(47,107,69,.12);
}
.ai-input button {
    border: 1px solid #cdd9cf;
    background: #2f6b45;
    color: #f6f1e7;
    padding: 11px 18px;
    border-radius: 40px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: background .15s, border-color .15s;
    white-space: nowrap;
}
.ai-input button:hover:not(:disabled) {
    background: #275636;
    border-color: #275636;
}
.ai-input button:disabled {
    background: #bcd0c0;
    border-color: #cdd9cf;
    color: #7c8a7f;
    cursor: not-allowed;
}
.ai-suggestion {
    display: inline-block;
    margin: 6px 6px 6px 0;
    padding: 6px 12px;
    border: 1px solid #cdd9cf;
    border-radius: 30px;
    background: #f4f8f3;
    font-size: 13px;
    color: #1f3a2e;
    cursor: pointer;
    transition: background .15s;
}
.ai-suggestion:hover {
    background: #e6efe2;
}
.ai-followups {
    margin-top: 8px;
}
.ai-empty {
    padding: 40px 18px;
    text-align: center;
    color: #5b6b5f;
    font-size: 14.5px;
    line-height: 1.6;
}
.ai-empty button {
    margin-top: 12px;
    background: #2f6b45;
    color: #f6f1e7;
    border: none;
    padding: 10px 18px;
    border-radius: 40px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
}
.ai-disabled {
    opacity: .6;
    pointer-events: none;
}
.ai-note {
    margin-top: 12px;
    font-size: 12px;
    color: #5b6b5f;
    text-align: center;
}
.ai-products {
    margin-top: 8px;
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.ai-products .pill {
    border: 1px solid #cdd9cf;
    border-radius: 30px;
    background: #f4f8f3;
    padding: 5px 11px;
    font-size: 12.5px;
    text-decoration: none;
    color: #1f3a2e;
}
.ai-products .pill small {
    color: #5b6b5f;
    margin-left: 6px;
}
</style>

<div class="container" style="max-width:720px">
    <div class="ai-banner">
        <h2><?= e(t('assistant_title')) ?></h2>
        <p><?= e(t('assistant_description')) ?></p>
        <div class="chips">
            <?php foreach ([
                'en' => 'How much urea for wheat?',
                'hi' => 'गेहूँ में यूरिया कितना लगाएं?',
                'kn' => 'ಗೋಧಿಗೆ ಯೂರಿಯಾ ಎಷ್ಟು ಬೇಕು?',
            ] as $l => $label): ?>
                <a class="chip" href="#" data-prompt="<?= e($label) ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>
        <?php if (!$ready): ?>
            <p class="ai-note" style="margin-top:10px;color:#a33a2b"><?= e(t('assistant_offline')) ?></p>
            <p class="ai-note" style="margin-top:4px">
                Start the chat service: open a terminal in <code>python-ai/</code> and run
                <code>python run.py start</code>, then reload this page.
                If the chat service is not needed, the rest of the shop works normally.
            </p>
        <?php endif; ?>
    </div>

    <div class="ai-card">
        <div class="ai-head">
            <div class="avatar" aria-hidden="true">🌱</div>
            <div class="who">
                <strong><?= e(t('assistant_name')) ?></strong>
                <small><?= e(t('assistant_sub')) ?></small>
            </div>
            <div class="head-actions">
                <?php if ($user !== null): ?>
                    <span class="ai-status">
                        <span class="dot <?= $ready ? '' : 'off' ?>" aria-hidden="true"></span>
                        <span class="sr-only"><?= $ready ? e(t('assistant_online')) : e(t('assistant_offline')) ?></span>
                        <?= $ready ? e(t('assistant_online')) : e(t('assistant_offline')) ?>
                    </span>
                <?php else: ?>
                    <a class="ai-status" href="login.php"><?= e(t('nav_login')) ?></a>
                <?php endif; ?>
                <form method="post" class="ai-clear-form">
                    <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="ai_action" value="clear">
                    <button type="submit" class="link-button" title="<?= e(t('assistant_clear')) ?>"><?= e(t('assistant_clear')) ?></button>
                </form>
            </div>
        </div>

        <div class="msg-stack" id="ai-messages">
            <?php if ($welcomeShown && !$lastReplyError): ?>
                <div class="msg assistant">
                    <span class="meta"><?= e(t('assistant_name')) ?> · <?= e(t('lang_' . $lang)) ?></span>
                    <?= e($firstMessages[$lang] ?? $firstMessages['en']) ?>
                </div>
            <?php endif; ?>

            <?php if ($lastReplyError): ?>
                <div class="msg assistant">
                    <span class="meta"><?= e(t('assistant_error')) ?></span>
                    <?= e($lastReplyError) ?>
                </div>
            <?php elseif ($lastReply): ?>
                <div class="msg user">
                    <span class="meta"><?= e($user['name'] ? explode(' ', trim($user['name']))[0] : t('you')) ?></span>
                    <?= e($_POST['ai_message'] ?? '') ?>
                </div>
                <div class="msg assistant">
                    <span class="meta">
                        <?= e(t('assistant_name')) ?> ·
                        <?= e(t('lang_' . $lang)) ?>
                        <?php if (!empty($lastReply['latency_ms'])): ?>
                            · <?= (int) $lastReply['latency_ms'] ?>ms
                        <?php endif; ?>
                        <?php if (!empty($lastReply['provider']) && $lastReply['provider'] !== 'local'): ?>
                            · <?= e(ucfirst($lastReply['provider'])) ?>
                        <?php endif; ?>
                    </span>
                    <?= e($lastReply['reply']) ?>
                    <?php if (!empty($lastReply['disclaimer'])): ?>
                        <div class="disclaimer"><?= e($lastReply['disclaimer']) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($lastReply['products'])): ?>
                        <div class="ai-products">
                            <?php foreach ($lastReply['products'] as $p): ?>
                                <a class="pill" href="<?= e($p['url'] ?? '#') ?>">
                                    <?= e($p['name'] ?? $p['name_en_txt'] ?? $p['slug']) ?>
                                    <small><?= e(money((int) ($p['price'] ?? 0))) ?></small>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($welcomeShown && !$lastReplyError && $ready && $userId !== null): ?>
                <div class="ai-empty">
                    <?= e(t('assistant_hint')) ?>
                    <button type="button" id="ai-start-demo"><?= e(t('assistant_start_demo')) ?></button>
                </div>
            <?php endif; ?>
        </div>

        <div class="ai-input <?= (!$ready || $userId === null) ? 'ai-disabled' : '' ?>">
            <input
                type="text"
                id="ai-input"
                name="ai_message"
                placeholder="<?= e(t('assistant_placeholder')) ?>"
                <?= (!$ready || $userId === null) ? 'disabled' : '' ?>
                autocomplete="off"
                maxlength="1000"
            >
            <button id="ai-send" type="button"
                <?= (!$ready || $userId === null) ? 'disabled' : '' ?>
            >
                <?= e(t('assistant_send')) ?>
            </button>
            <button id="ai-clear-btn" type="button" class="link-button"
                title="<?= e(t('assistant_clear')) ?>"
            ><?= e(t('assistant_clear')) ?></button>
        </div>
        <div class="ai-note">
            <?= e(t('assistant_note')) ?>
            <?php if ($userId !== null): ?>
                · <span id="ai-rate"><?= $rateRemaining ?></span> <?= e(t('assistant_rate_label')) ?>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($user === null): ?>
        <div class="card" style="margin-top:22px;background:#f4f8f3;border:1px solid #cdd9cf">
            <p style="margin:0;font-size:14.5px;color:#1f3a2e">
                <?= e(t('assistant_login_note')) ?>
            </p>
            <p style="margin:10px 0 0;font-size:13.5px;color:#5b6b5f">
                <a href="login.php"><?= e(t('nav_login')) ?></a>
                <?php if (!isset($_SESSION['prev']) || $_SESSION['prev'] !== 'assistant'): ?>
                    <a href="register.php"><?= e(t('nav_register')) ?></a>
                <?php endif; ?>
            </p>
        </div>
    <?php endif; ?>
</div>

<script>
(function () {
    'use strict';
    var formToken = '<?= e(csrf_token()) ?>';
    var lang = '<?= e($lang) ?>';
    var userId = <?= json_encode($userId) ?>;
    var ready = <?= json_encode($ready) ?>;
    var input = document.getElementById('ai-input');
    var send = document.getElementById('ai-send');
    var clearBtn = document.getElementById('ai-clear-btn');
    var messages = document.getElementById('ai-messages');
    var rateEl = document.getElementById('ai-rate');
    var disabled = !ready || userId === null;

    if (disabled) {
        input.disabled = true;
        send.disabled = true;
        input.title = '<?= e(t('assistant_offline')) ?>';
        send.title = '<?= e(t('assistant_offline')) ?>';
    }

    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function postAsk(message) {
        if (!ready || userId === null) return;
        var fd = new FormData();
        fd.append('_token', formToken);
        fd.append('message', message);
        fd.append('lang', lang);
        var x = new XMLHttpRequest();
        x.open('POST', 'api/ai-chat.php', true);
        x.onload = function () {
            var div = document.createElement('div');
            div.className = 'msg';
            try {
                var j = JSON.parse(x.responseText);
                if (j.ok && j.reply) {
                    var userDiv = document.createElement('div');
                    userDiv.className = 'msg user';
                    var whoName = '<?= e($user['name'] ? explode(' ', trim($user['name']))[0] : t('you')) ?>';
                    userDiv.innerHTML = '<span class="meta">' + escapeHtml(whoName) + '</span>' + escapeHtml(message);
                    messages.appendChild(userDiv);
                    var aDiv = document.createElement('div');
                    aDiv.className = 'msg assistant';
                    var meta = '<span class="meta"><?= e(t('assistant_name')) ?> · ' + lang +
                        ' · ' + (j.latency_ms || 0) + 'ms';
                    if (j.provider && j.provider !== 'local') meta += ' · ' + escapeHtml(j.provider);
                    meta += '</span>';
                    var body = escapeHtml(j.reply).replace(/\n/g, '<br>');
                    var inner = meta + body;
                    if (j.disclaimer) inner += '<div class="disclaimer">' + escapeHtml(j.disclaimer) + '</div>';
                    if (j.products && j.products.length) {
                        inner += '<div class="ai-products">';
                        j.products.forEach(function (p) {
                            var name = p.name || p.name_en_txt || p.slug;
                            var url = p.url || '#';
                            var price = p.price || 0;
                            var money = price ? '<small>₹' + price.toLocaleString('en-IN') + '</small>' : '';
                            inner += '<a class="pill" href="' + url + '">' + escapeHtml(name) + money + '</a>';
                        });
                        inner += '</div>';
                    }
                    if (j.suggestions && j.suggestions.length) {
                        inner += '<div class="ai-followups">';
                        j.suggestions.forEach(function (s) {
                            inner += '<span class="ai-suggestion">' + escapeHtml(s) + '</span>';
                        });
                        inner += '</div>';
                    }
                    aDiv.innerHTML = inner;
                    messages.appendChild(aDiv);
                    messages.scrollTop = messages.scrollHeight;
                } else {
                    div.className = 'msg assistant';
                    div.innerHTML = '<span class="meta">Error</span>' + escapeHtml(j.error || 'Something went wrong.');
                    messages.appendChild(div);
                    messages.scrollTop = messages.scrollHeight;
                }
            } catch (e) {
                div.className = 'msg assistant';
                div.textContent = 'Unexpected response.';
                messages.appendChild(div);
                messages.scrollTop = messages.scrollHeight;
            }
            if (rateEl) {
                var left = parseInt(rateEl.textContent, 10) || 0;
                rateEl.textContent = Math.max(0, left - 1);
            }
        };
        x.onerror = function () {
            var div = document.createElement('div');
            div.className = 'msg assistant';
            div.textContent = '<?= e(t('assistant_network_error')) ?>';
            messages.appendChild(div);
            messages.scrollTop = messages.scrollHeight;
        };
        x.send(fd);
        var u = document.createElement('div');
        u.className = 'msg user';
        u.textContent = message;
        messages.appendChild(u);
        messages.scrollTop = messages.scrollHeight;
        input.value = '';
        input.focus();
    }

    function clearConversation() {
        var fd = new FormData();
        fd.append('_token', formToken);
        fd.append('ai_action', 'clear');
        var x = new XMLHttpRequest();
        x.open('POST', '', true);
        x.onload = function () {
            messages.innerHTML = '';
            var g = document.createElement('div');
            g.className = 'msg assistant';
            g.textContent = '<?= e($firstMessages[$lang] ?? $firstMessages["en"]) ?>';
            messages.appendChild(g);
            messages.scrollTop = messages.scrollHeight;
        };
        x.onerror = function () { window.location.reload(); };
        x.send(fd);
        if (rateEl) rateEl.textContent = <?= json_encode($rateRemaining) ?>;
    }

    function sendClick() {
        var m = (input.value || '').trim();
        if (m === '') return;
        postAsk(m);
    }

    function promptClick(e) {
        var el = e.target.closest('.chip, .ai-suggestion');
        if (!el) return;
        var p = el.getAttribute('data-prompt') || el.textContent;
        if (p) {
            input.value = p;
            sendClick();
        }
    }

    send.addEventListener('click', sendClick);
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendClick();
        }
    });
    clearBtn.addEventListener('click', clearConversation);
    document.addEventListener('click', promptClick);

    <?php if ($welcomeShown && $ready && $userId !== null): ?>
    var demo = document.getElementById('ai-start-demo');
    if (demo) demo.addEventListener('click', function () {
        var prompts = [
            '<?= e(addslashes($firstMessages[$lang] ?? $firstMessages["en"])) ?>',
            '<?= e(addslashes(t('assistant_suggest_1', [], $lang) ?: '')) ?>',
            '<?= e(addslashes(t('assistant_suggest_2', [], $lang) ?: '')) ?>'
        ];
        var i = 0;
        function next() {
            if (i >= prompts.length) return;
            input.value = prompts[i];
            i++;
            setTimeout(sendClick, 350);
        }
        next();
    });
    <?php endif; ?>
})();
</script>
<?php
require __DIR__ . '/includes/footer.php';
