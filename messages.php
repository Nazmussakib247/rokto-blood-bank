<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/chat.php';
require_login();
$active = '';
$me = (int)current_user_id();
$verified = is_verified();

$activeId = 0;
$activeErr = '';

$startWith = null; // user we are offering to start a chat with (GET ?to=)

if ($verified) {
    // Creating a conversation changes data, so it only happens on POST with a CSRF token.
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['start_to'])) {
        csrf_verify();
        $to = (int)$_POST['start_to'];
        $cid = rate_limit('chat_start', 30, 3600) ? find_or_create_conversation($me, $to) : null;
        if ($cid === null) { $activeErr = 'unavailable'; }
        else { redirect('messages.php?c=' . $cid); }
    } elseif (($to = (int)($_GET['to'] ?? 0)) > 0) {
        $cid = find_conversation($me, $to);
        if ($cid !== null && conversation_for($cid, $me)) {
            redirect('messages.php?c=' . $cid);
        } elseif ($to !== $me && !is_blocked_between($me, $to) && can_start_conversation($me, $to)) {
            $startWith = chat_user($to);
        } else {
            $activeErr = 'unavailable';
        }
    } elseif (($c = (int)($_GET['c'] ?? 0)) > 0) {
        if (conversation_for($c, $me)) { $activeId = $c; }
    }
}

$convList = $verified ? conversation_list($me) : [];

$conv = null; $other = null; $messages = []; $blocked = false; $iBlocked = false;
if ($activeId) {
    $conv  = conversation_for($activeId, $me);
    $otherId = counterpart_id($conv, $me);
    $other = row('SELECT id, name, blood_group FROM users WHERE id = ?', [$otherId]);
    $blocked  = is_blocked_between($me, $otherId);
    $iBlocked = has_blocked($me, $otherId);
    // Mark incoming messages read on open.
    q('UPDATE messages SET is_read = 1 WHERE conversation_id = ? AND sender_id <> ? AND is_read = 0', [$activeId, $me]);
    $messages = all('SELECT id, sender_id, body, created_at FROM messages WHERE conversation_id = ? ORDER BY id ASC', [$activeId]);
}
$lastId = $messages ? (int)end($messages)['id'] : 0;
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
    <?php $pageCss = 'messages'; include __DIR__ . '/includes/page_head.php'; ?>
    <title><?= te('messages_title') ?> - <?= te('brand') ?></title>
</head>
<body>
    <?php include 'head.php'; ?>

    <div class="chat-wrap">
        <div class="container">
            <?php if (!$verified): ?>
                <div class="chat-shell p-5 text-center">
                    <i class="fas fa-envelope-circle-check fa-3x text-danger mb-3"></i>
                    <h3><?= te('verify_to_chat_title') ?></h3>
                    <p class="text-secondary"><?= te('verify_to_chat_text') ?></p>
                    <a href="verify_email.php" class="btn btn-danger"><?= te('verify_banner_link') ?></a>
                </div>
            <?php else: ?>
                <?php
                // On phones only one column fits. Show the thread side whenever it
                // has something to act on (a chat, a start prompt, an error, or the
                // how-to when there are no chats yet); otherwise show the list.
                $showThread = $activeId || $startWith || $activeErr !== '' || !$convList;
                ?>
                <div class="chat-shell">
                    <div class="row g-0">
                        <!-- Conversation list -->
                        <div class="col-md-4 conv-col <?= $showThread ? 'hide-mobile' : '' ?>">
                            <div class="p-3 border-bottom"><strong><?= te('msg_conversations') ?></strong></div>
                            <div class="conv-list">
                                <?php if (!$convList): ?>
                                    <p class="text-secondary p-3 mb-0"><?= te('msg_no_conversations') ?></p>
                                <?php else: foreach ($convList as $c): ?>
                                    <a class="conv-item <?= (int)$c['conversation_id']===$activeId?'active':'' ?>" href="messages.php?c=<?= (int)$c['conversation_id'] ?>">
                                        <?php if ((int)$c['unread'] > 0): ?><span class="badge bg-danger rounded-pill"><?= (int)$c['unread'] ?></span><?php endif; ?>
                                        <strong><?= e($c['other_name']) ?></strong>
                                        <?php if ($c['other_bg']): ?><span class="badge bg-light text-danger ms-1"><?= e($c['other_bg']) ?></span><?php endif; ?>
                                        <div class="small text-muted text-truncate"><?= e($c['last_body'] ?? '') ?></div>
                                    </a>
                                <?php endforeach; endif; ?>
                            </div>
                        </div>

                        <!-- Thread -->
                        <div class="col-md-8 thread-col <?= $showThread ? '' : 'hide-mobile' ?>">
                            <?php if ($activeErr === 'unavailable'): ?>
                                <div class="p-5 text-center">
                                    <i class="fas fa-ban fa-3x text-secondary mb-3"></i>
                                    <h4><?= te('msg_unavailable') ?></h4>
                                    <p class="text-secondary"><?= te('msg_cannot_start_text') ?></p>
                                </div>
                            <?php elseif ($startWith): ?>
                                <div class="p-5 text-center">
                                    <i class="fas fa-comment-medical fa-3x text-danger mb-3"></i>
                                    <h4><?= te('msg_start_title', ['name' => $startWith['name']]) ?></h4>
                                    <form method="post" action="messages.php" class="mt-3">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="start_to" value="<?= (int)$startWith['id'] ?>">
                                        <button type="submit" class="btn btn-danger"><?= te('msg_start_btn') ?></button>
                                    </form>
                                </div>
                            <?php elseif (!$activeId): ?>
                                <div class="chat-howto">
                                    <i class="fas fa-comments fa-3x mb-3"></i>
                                    <p class="mb-4"><?= te($convList ? 'msg_select' : 'msg_no_conversations') ?></p>
                                    <h5><?= te('msg_how_title') ?></h5>
                                    <ol class="howto-steps">
                                        <li><?= te('msg_how_1') ?></li>
                                        <li><?= te('msg_how_2') ?></li>
                                        <li><?= te('msg_how_3') ?></li>
                                    </ol>
                                    <a href="search.php" class="btn btn-danger"><i class="fas fa-search me-1"></i><?= te('search_title') ?></a>
                                </div>
                            <?php else: ?>
                                <div class="thread">
                                    <div class="thread-head">
                                        <div>
                                            <a href="messages.php" class="btn btn-sm btn-light d-md-none me-2"><i class="fas fa-arrow-left"></i></a>
                                            <strong><?= e($other['name']) ?></strong>
                                            <?php if ($other['blood_group']): ?><span class="badge bg-danger ms-1"><?= e($other['blood_group']) ?></span><?php endif; ?>
                                            <a href="donor.php?id=<?= (int)$other['id'] ?>" class="small ms-2 text-decoration-none"><?= te('btn_view_profile') ?></a>
                                        </div>
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-label="<?= te('msg_menu') ?>"><i class="fas fa-ellipsis-vertical"></i></button>
                                            <ul class="dropdown-menu dropdown-menu-end">
                                                <?php if ($iBlocked): ?>
                                                    <li><button class="dropdown-item" type="button" data-chat-action="unblock"><?= te('msg_unblock') ?></button></li>
                                                <?php else: ?>
                                                    <li><button class="dropdown-item" type="button" data-chat-action="block"><?= te('msg_block') ?></button></li>
                                                <?php endif; ?>
                                                <li><button class="dropdown-item text-danger" type="button" data-chat-report><?= te('msg_report') ?></button></li>
                                            </ul>
                                        </div>
                                    </div>

                                    <div class="safety"><i class="fas fa-shield-heart me-1"></i><strong><?= te('safety_title') ?>:</strong> <?= te('safety_text') ?></div>

                                    <div class="thread-body" id="threadBody">
                                        <?php if (!$messages): ?>
                                            <p class="text-center text-muted" id="emptyThread"><?= te('msg_empty_thread') ?></p>
                                        <?php endif; ?>
                                        <?php foreach ($messages as $m): $mine = (int)$m['sender_id']===$me; ?>
                                            <div class="msg <?= $mine?'me':'them' ?>"><?= e($m['body']) ?></div>
                                        <?php endforeach; ?>
                                    </div>

                                    <div class="thread-foot">
                                        <?php if ($blocked): ?>
                                            <div class="alert alert-secondary mb-0 py-2 text-center"><?= $iBlocked ? te('msg_blocked_notice') : te('msg_unavailable_text') ?></div>
                                        <?php else: ?>
                                            <form id="sendForm" class="d-flex gap-2">
                                                <input type="text" class="form-control" id="msgInput" maxlength="2000" placeholder="<?= te('msg_input_placeholder') ?>" autocomplete="off" required>
                                                <button class="btn btn-danger" type="submit"><i class="fas fa-paper-plane"></i></button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php include 'footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script nonce="<?= e(csp_nonce()) ?>">
    (function () {
        const CSRF = <?= json_encode(csrf_token()) ?>;
        const CONV = <?= (int)$activeId ?>;
        const OTHER = <?= (int)($other['id'] ?? 0) ?>;
        let lastId = <?= (int)$lastId ?>;
        const body = document.getElementById('threadBody');
        if (!CONV || !body) return;

        function esc(s){ const d=document.createElement('div'); d.textContent=s; return d.innerHTML; }
        const shown = new Set(<?= json_encode(array_map(static fn($m) => (int)$m['id'], $messages)) ?>);
        function append(m){
            // send and poll can return the same message; draw each id once
            const id = Number(m.id);
            if (shown.has(id)) return;
            shown.add(id);
            const e = document.getElementById('emptyThread'); if (e) e.remove();
            const div = document.createElement('div');
            div.className = 'msg ' + (m.mine ? 'me' : 'them');
            div.textContent = m.body;                    // textContent => XSS-safe render
            body.appendChild(div);
            body.scrollTop = body.scrollHeight;
        }
        body.scrollTop = body.scrollHeight;

        async function poll(){
            try {
                const r = await fetch('api/chat/poll.php?conversation_id='+CONV+'&after_id='+lastId, {headers:{'X-Requested-With':'fetch'}});
                if (r.status === 204) return;
                if (!r.ok) return;
                const d = await r.json();
                let gotTheirs = false;
                (d.messages||[]).forEach(function(m){ append(m); lastId = Math.max(lastId, m.id); if (!m.mine) gotTheirs = true; });
                if (gotTheirs) {
                    fetch('api/chat/read.php', {method:'POST', headers:{'X-CSRF-Token':CSRF,'Content-Type':'application/x-www-form-urlencoded'}, body:'conversation_id='+CONV});
                }
            } catch(e){}
        }
        setInterval(poll, 4000);

        const form = document.getElementById('sendForm');
        if (form) form.addEventListener('submit', async function(ev){
            ev.preventDefault();
            const input = document.getElementById('msgInput');
            const text = input.value.trim();
            if (!text) return;
            input.value='';
            try {
                const r = await fetch('api/chat/send.php', {
                    method:'POST',
                    headers:{'X-CSRF-Token':CSRF,'Content-Type':'application/x-www-form-urlencoded'},
                    body:'conversation_id='+CONV+'&body='+encodeURIComponent(text)
                });
                const d = await r.json();
                if (d.success && d.message){ append(d.message); lastId = Math.max(lastId, d.message.id); }
                else { alert(<?= json_encode(t('msg_send_failed')) ?>); }
            } catch(e){ alert(<?= json_encode(t('msg_send_failed')) ?>); }
        });

        window.chatAction = async function(kind){
            await fetch('api/chat/'+kind+'.php', {method:'POST', headers:{'X-CSRF-Token':CSRF,'Content-Type':'application/x-www-form-urlencoded'}, body:'to='+OTHER});
            location.reload();
        };
        window.chatReport = async function(){
            const reason = prompt(<?= json_encode(t('msg_report_prompt')) ?>);
            if (reason === null) return;
            await fetch('api/chat/report.php', {method:'POST', headers:{'X-CSRF-Token':CSRF,'Content-Type':'application/x-www-form-urlencoded'}, body:'to='+OTHER+'&reason='+encodeURIComponent(reason)});
            alert(<?= json_encode(t('msg_reported')) ?>);
        };
        // Wired here instead of onclick="" so the CSP can block inline handlers.
        document.querySelectorAll('[data-chat-action]').forEach(function(b){
            b.addEventListener('click', function(){ window.chatAction(b.getAttribute('data-chat-action')); });
        });
        document.querySelectorAll('[data-chat-report]').forEach(function(b){
            b.addEventListener('click', function(){ window.chatReport(); });
        });
    })();
    </script>
</body>
</html>
