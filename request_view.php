<?php
/**
 * Single blood request view — donors offer to help, requesters manage offers.
 */
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/requests.php';
require_once __DIR__ . '/includes/responses.php';
require_once __DIR__ . '/includes/upload.php';
$active = 'need';

expire_old_requests();

$rid = (int)($_GET['id'] ?? 0);
$req = $rid > 0 ? row(
    'SELECT br.*, u.name AS requester_name
     FROM blood_requests br LEFT JOIN users u ON u.id = br.requester_id
     WHERE br.id = ?',
    [$rid]
) : null;

if (!$req) {
    http_response_code(404);
    include __DIR__ . '/404.php';
    exit;
}

$user       = auth_user();
$loggedIn   = $user !== null;
$uid        = $loggedIn ? (int)$user['id'] : 0;
$isOwner    = $loggedIn && (int)($req['requester_id'] ?? 0) === $uid;
$myResponse = $loggedIn ? get_response($rid, $uid) : null;
$canRespond = can_respond_to_request($req, $user);

// ---------------------------------------------------------------------------
// Actions
// ---------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    require_login();
    $action = $_POST['action'] ?? '';

    if ($action === 'offer') {
        if (!rate_limit('respond', 10, 3600)) {
            flash('error', t('err_pw_ratelimited'));
        } elseif (!$canRespond['ok']) {
            flash('error', t($canRespond['reason']));
        } else {
            $res = create_response($rid, $uid, trim($_POST['message'] ?? ''));
            flash($res['ok'] ? 'success' : 'error', t($res['ok'] ? 'resp_sent' : $res['reason']));
        }
        redirect('request_view.php?id=' . $rid);
    }

    if ($action === 'withdraw') {
        $ok = withdraw_response($rid, $uid);
        flash($ok ? 'success' : 'error', t($ok ? 'resp_withdrawn' : 'resp_closed'));
        redirect('request_view.php?id=' . $rid);
    }

    if ($action === 'response_status' && $isOwner) {
        $ok = update_response_status(
            (int)($_POST['response_id'] ?? 0),
            $uid,
            (string)($_POST['status'] ?? '')
        );
        flash($ok ? 'success' : 'error', t($ok ? 'resp_updated' : 'resp_closed'));
        redirect('request_view.php?id=' . $rid);
    }

    redirect('request_view.php?id=' . $rid);
}

$responses = $isOwner ? list_responses($rid) : [];
$respCount = count_responses($rid);

$urgClass = ['normal' => 'secondary', 'urgent' => 'warning', 'critical' => 'danger'];
$stClass  = ['open' => 'success', 'fulfilled' => 'primary', 'expired' => 'secondary', 'cancelled' => 'dark'];
$respClass= ['offered' => 'warning', 'accepted' => 'info', 'declined' => 'secondary', 'donated' => 'success'];
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
    <?php
    // Shared request links preview as "B+ blood needed" with hospital and area.
    // The patient's name stays out of the preview.
    $pageCss         = 'request_view';
    $metaTitle       = t('meta_req_title', ['bg' => (string)$req['blood_group']]);
    $metaDescription = t('meta_req_desc', [
        'units'    => (string)(int)$req['units'],
        'hospital' => (string)$req['hospital'],
        'district' => (string)$req['district'],
    ]);
    $metaType    = 'article';
    $metaNoindex = true;
    include __DIR__ . '/includes/page_head.php';
    ?>
</head>
<body>
<?php include 'head.php'; ?>

<div class="page-wrap">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-7">
                <?= render_flashes() ?>

                <div class="req-card mb-4">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                        <div>
                            <h3 class="mb-1"><?= e($req['patient_name']) ?></h3>
                            <span class="badge bg-<?= $urgClass[$req['urgency']] ?? 'secondary' ?> me-1">
                                <?= te('req_urgency_' . $req['urgency']) ?>
                            </span>
                            <span class="badge bg-<?= $stClass[$req['status']] ?? 'secondary' ?>">
                                <?= te('req_status_' . $req['status']) ?>
                            </span>
                        </div>
                        <span class="badge bg-danger fs-4 px-3 py-2"><?= e($req['blood_group']) ?></span>
                    </div>

                    <div class="mb-3">
                        <div class="meta-row">
                            <span class="text-secondary"><?= te('reqc_units') ?></span>
                            <strong><?= (int)$req['units'] ?></strong>
                        </div>
                        <?php if (!empty($req['hospital'])): ?>
                        <div class="meta-row">
                            <span class="text-secondary"><?= te('req_card_hospital') ?></span>
                            <strong><?= e($req['hospital']) ?></strong>
                        </div>
                        <?php endif; ?>
                        <div class="meta-row">
                            <span class="text-secondary"><?= te('search_district') ?></span>
                            <strong><?= e(implode(', ', array_filter([$req['upazila'], $req['district']]))) ?: '—' ?></strong>
                        </div>
                        <?php if (!empty($req['needed_by'])): ?>
                        <div class="meta-row">
                            <span class="text-secondary"><?= te('req_card_needed_by') ?></span>
                            <strong><?= e($req['needed_by']) ?></strong>
                        </div>
                        <?php endif; ?>
                        <div class="meta-row">
                            <span class="text-secondary"><?= te('req_card_posted') ?></span>
                            <strong><?= e(substr((string)$req['created_at'], 0, 10)) ?></strong>
                        </div>
                        <?php if ($loggedIn && !empty($req['contact_phone'])): ?>
                        <div class="meta-row">
                            <span class="text-secondary"><?= te('req_card_contact') ?></span>
                            <strong>
                                <?= e($req['contact_name'] ?: ($req['requester_name'] ?: '—')) ?> ·
                                <a href="tel:<?= e($req['contact_phone']) ?>"><?= e($req['contact_phone']) ?></a>
                            </strong>
                        </div>
                        <?php elseif (!empty($req['contact_phone'])): ?>
                        <div class="meta-row">
                            <span class="text-secondary"><?= te('req_card_contact') ?></span>
                            <a href="login.php" class="text-danger"><?= te('req_card_login_contact') ?></a>
                        </div>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($req['details'])): ?>
                        <div class="bg-light rounded p-3 mb-3">
                            <div class="small text-secondary mb-1"><?= te('reqc_details') ?></div>
                            <div style="white-space:pre-wrap;"><?= e($req['details']) ?></div>
                        </div>
                    <?php endif; ?>

                    <?php if ($respCount > 0): ?>
                        <p class="text-success mb-0">
                            <i class="fas fa-hand-holding-heart me-1"></i>
                            <?= te('resp_count', ['n' => $respCount]) ?>
                        </p>
                    <?php endif; ?>
                </div>

                <!-- Offers management (requester only) -->
                <?php if ($isOwner): ?>
                    <div class="req-card">
                        <h5 class="mb-3"><i class="fas fa-hand-holding-heart me-2 text-danger"></i><?= te('resp_offers_title') ?></h5>
                        <?php if (!$responses): ?>
                            <p class="text-secondary mb-0"><?= te('resp_none') ?></p>
                        <?php else: foreach ($responses as $r):
                            $av = avatar_url($r['avatar'] ?? null); ?>
                            <div class="offer-card mb-3">
                                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <?php if ($av): ?>
                                            <img src="<?= e($av) ?>" alt="" loading="lazy" decoding="async" class="rounded-circle"
                                                 style="width:44px;height:44px;object-fit:cover;">
                                        <?php else: ?>
                                            <span class="rounded-circle d-inline-flex align-items-center justify-content-center"
                                                  style="width:44px;height:44px;background:#dc354520;color:#dc3545;font-weight:600;">
                                                <?= e(mb_strtoupper(mb_substr((string)$r['name'], 0, 1))) ?>
                                            </span>
                                        <?php endif; ?>
                                        <div>
                                            <div class="fw-semibold"><?= e($r['name']) ?>
                                                <span class="badge bg-danger badge-sm ms-1"><?= e($r['blood_group']) ?></span>
                                            </div>
                                            <div class="small text-secondary">
                                                <?= e(implode(', ', array_filter([$r['upazila'], $r['district']]))) ?: '—' ?>
                                            </div>
                                        </div>
                                    </div>
                                    <span class="badge bg-<?= $respClass[$r['status']] ?? 'secondary' ?>">
                                        <?= te('resp_status_' . $r['status']) ?>
                                    </span>
                                </div>

                                <?php if (!empty($r['message'])): ?>
                                    <p class="small mt-2 mb-2 bg-light rounded p-2" style="white-space:pre-wrap;"><?= e($r['message']) ?></p>
                                <?php endif; ?>

                                <div class="d-flex flex-wrap gap-2 mt-2 align-items-center">
                                    <?php if ((int)$r['show_phone'] === 1): ?>
                                        <a href="tel:<?= e($r['phone']) ?>" class="btn btn-sm btn-danger">
                                            <i class="fas fa-phone me-1"></i><?= e($r['phone']) ?>
                                        </a>
                                    <?php endif; ?>
                                    <a href="messages.php?to=<?= (int)$r['donor_id'] ?>" class="btn btn-sm btn-outline-danger">
                                        <i class="fas fa-comment me-1"></i><?= te('btn_message_donor') ?>
                                    </a>

                                    <?php if ($r['status'] === 'offered'): ?>
                                        <form method="POST" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="response_status">
                                            <input type="hidden" name="response_id" value="<?= (int)$r['id'] ?>">
                                            <button name="status" value="accepted" class="btn btn-sm btn-outline-info">
                                                <i class="fas fa-check me-1"></i><?= te('resp_accept') ?>
                                            </button>
                                        </form>
                                        <form method="POST" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="response_status">
                                            <input type="hidden" name="response_id" value="<?= (int)$r['id'] ?>">
                                            <button name="status" value="declined" class="btn btn-sm btn-outline-secondary">
                                                <?= te('resp_decline') ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if (in_array($r['status'], ['offered', 'accepted'], true)): ?>
                                        <form method="POST" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="response_status">
                                            <input type="hidden" name="response_id" value="<?= (int)$r['id'] ?>">
                                            <button name="status" value="donated" class="btn btn-sm btn-success"
                                                    data-confirm="<?= te('resp_mark_donated') ?>?">
                                                <i class="fas fa-droplet me-1"></i><?= te('resp_mark_donated') ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Sidebar: offer to help -->
            <div class="col-lg-5">
                <div class="req-card">
                    <h5 class="mb-3"><i class="fas fa-hand-holding-heart me-2 text-danger"></i><?= te('resp_offer_title') ?></h5>

                    <?php if ($myResponse): ?>
                        <div class="alert alert-info small">
                            <?= te('resp_already') ?><br>
                            <strong><?= te('resp_status_' . $myResponse['status']) ?></strong>
                        </div>
                        <?php if ($myResponse['status'] === 'offered'): ?>
                            <form method="POST">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="withdraw">
                                <button class="btn btn-sm btn-outline-secondary"><?= te('resp_withdraw') ?></button>
                            </form>
                        <?php endif; ?>

                    <?php elseif (!$loggedIn): ?>
                        <p class="text-secondary small"><?= te('resp_offer_sub') ?></p>
                        <a href="login.php?next=request_view.php" class="btn btn-danger w-100">
                            <i class="fas fa-right-to-bracket me-1"></i><?= te('nav_login') ?>
                        </a>

                    <?php elseif (!$canRespond['ok']): ?>
                        <div class="alert alert-warning small mb-0"><?= te($canRespond['reason']) ?></div>
                        <?php if ($canRespond['reason'] === 'resp_verify_first'): ?>
                            <a href="verify_email.php" class="btn btn-sm btn-danger mt-2"><?= te('verify_banner_link') ?></a>
                        <?php endif; ?>

                    <?php else: ?>
                        <p class="text-secondary small"><?= te('resp_offer_sub') ?></p>
                        <form method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="offer">
                            <div class="mb-3">
                                <label class="form-label small" for="message"><?= te('resp_message_label') ?></label>
                                <textarea class="form-control" id="message" name="message" rows="3"
                                          maxlength="500" placeholder="<?= te('resp_message_ph') ?>"></textarea>
                            </div>
                            <button class="btn btn-danger w-100">
                                <i class="fas fa-paper-plane me-1"></i><?= te('resp_submit') ?>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>

                <a href="requests.php" class="btn btn-outline-secondary w-100 mt-3">
                    <i class="fas fa-arrow-left me-1"></i><?= te('requests_title') ?>
                </a>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
