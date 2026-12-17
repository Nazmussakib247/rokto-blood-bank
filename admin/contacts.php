<?php
/**
 * Admin — contact query inbox. Read, reply by email, resolve, delete.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin.php';
require_once __DIR__ . '/../includes/mailer.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $cid    = (int)($_POST['contact_id'] ?? 0);
    $c      = $cid > 0 ? row('SELECT * FROM contact_queries WHERE id = ?', [$cid]) : null;

    if (!$c) {
        flash('error', 'Query not found.');
        redirect('contacts.php' . admin_qs());
    }

    switch ($action) {
        case 'reply':
            $reply = trim($_POST['reply'] ?? '');
            if ($reply === '') {
                flash('error', 'Reply cannot be empty.');
                break;
            }
            $siteName = setting('site_name', 'রক্ত');
            $subject  = 'Re: ' . ($c['subject'] ?: 'Your enquiry') . ' — ' . $siteName;
            $body     = "Hello " . $c['name'] . ",\n\n"
                      . $reply . "\n\n"
                      . "-------------------------------------------\n"
                      . "Your original message:\n" . $c['message'] . "\n"
                      . "-------------------------------------------\n\n"
                      . "Regards,\n" . $siteName;

            $sent = send_mail($c['email'], $subject, $body);
            q('UPDATE contact_queries SET admin_reply = ?, replied_at = UTC_TIMESTAMP(), status = \'resolved\' WHERE id = ?',
              [$reply, $cid]);
            admin_log('contact.reply', 'contact', $cid, $c['email']);
            flash($sent ? 'success' : 'warning',
                  $sent ? 'Reply sent to ' . $c['email'] . ' and query marked resolved.'
                        : 'Reply saved, but the email could not be delivered. Check SMTP settings.');
            break;

        case 'resolve':
            q('UPDATE contact_queries SET status = \'resolved\' WHERE id = ?', [$cid]);
            admin_log('contact.resolve', 'contact', $cid, $c['email']);
            flash('success', 'Query marked resolved.');
            break;

        case 'reopen':
            q('UPDATE contact_queries SET status = \'open\' WHERE id = ?', [$cid]);
            admin_log('contact.reopen', 'contact', $cid, $c['email']);
            flash('success', 'Query reopened.');
            break;

        case 'delete':
            q('DELETE FROM contact_queries WHERE id = ?', [$cid]);
            admin_log('contact.delete', 'contact', $cid, $c['email']);
            flash('success', 'Query deleted.');
            break;
    }
    redirect('contacts.php' . admin_qs());
}

$fStatus = trim($_GET['status'] ?? '');
$search  = trim($_GET['q'] ?? '');
$page    = max(1, (int)($_GET['p'] ?? 1));
$perPage = 20;
$offset  = ($page - 1) * $perPage;

$where  = '1=1';
$params = [];
if (in_array($fStatus, ['open', 'resolved'], true)) {
    $where .= ' AND status = ?';
    $params[] = $fStatus;
}
if ($search !== '') {
    $where .= ' AND (name LIKE ? OR email LIKE ? OR subject LIKE ? OR message LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}

$total    = (int)(row("SELECT COUNT(*) AS c FROM contact_queries WHERE $where", $params)['c'] ?? 0);
$pages    = (int)ceil($total / $perPage);
$contacts = all(
    "SELECT * FROM contact_queries WHERE $where
     ORDER BY FIELD(status,'open','resolved'), created_at DESC
     LIMIT $perPage OFFSET $offset",
    $params
);

$pageTitle = 'Contact Queries';
$navActive = 'contacts';
include __DIR__ . '/_header.php';
?>

<div class="filter-bar">
    <form method="GET" action="contacts.php" class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label small mb-1">Search</label>
            <input type="text" name="q" class="form-control form-control-sm"
                   placeholder="Name, email, subject, or message" value="<?= e($search) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">All</option>
                <option value="open"     <?= $fStatus==='open'?'selected':'' ?>>Open</option>
                <option value="resolved" <?= $fStatus==='resolved'?'selected':'' ?>>Resolved</option>
            </select>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button class="btn btn-sm btn-danger"><i class="fas fa-filter me-1"></i>Filter</button>
            <a href="contacts.php" class="btn btn-sm btn-outline-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="section-card">
    <div class="card-header">
        <i class="fas fa-envelope me-2 text-info"></i><?= number_format($total) ?> quer<?= $total === 1 ? 'y' : 'ies' ?>
    </div>
    <div class="p-3">
        <?php if ($contacts): foreach ($contacts as $c): ?>
            <div class="border rounded p-3 mb-3">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                    <div>
                        <div class="fw-semibold">
                            <?= e($c['subject'] ?: '(no subject)') ?>
                            <span class="badge badge-group bg-<?= $c['status']==='open'?'warning text-dark':'success' ?> ms-1">
                                <?= e($c['status']) ?>
                            </span>
                        </div>
                        <div class="small text-secondary">
                            <?= e($c['name']) ?> &lt;<?= e($c['email']) ?>&gt;
                            <?php if (!empty($c['phone'])): ?> · <?= e($c['phone']) ?><?php endif; ?>
                            · <?= e(substr((string)$c['created_at'], 0, 16)) ?>
                        </div>
                    </div>
                    <div class="d-flex gap-1">
                        <form method="POST" action="contacts.php<?= e(admin_qs()) ?>" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="contact_id" value="<?= (int)$c['id'] ?>">
                            <?php if ($c['status'] === 'open'): ?>
                                <button name="action" value="resolve" class="btn btn-sm btn-outline-success py-0 px-2"
                                        title="Mark resolved"><i class="fas fa-check"></i></button>
                            <?php else: ?>
                                <button name="action" value="reopen" class="btn btn-sm btn-outline-warning py-0 px-2"
                                        title="Reopen"><i class="fas fa-rotate-left"></i></button>
                            <?php endif; ?>
                            <button name="action" value="delete" class="btn btn-sm btn-outline-danger py-0 px-2"
                                    title="Delete" data-confirm="Delete this query?"><i class="fas fa-trash"></i></button>
                        </form>
                    </div>
                </div>

                <p class="mb-2 small" style="white-space:pre-wrap;"><?= e($c['message']) ?></p>

                <?php if (!empty($c['admin_reply'])): ?>
                    <div class="bg-light border-start border-3 border-success ps-3 py-2 mb-2">
                        <div class="small text-success fw-semibold mb-1">
                            <i class="fas fa-reply me-1"></i>Replied <?= e(substr((string)$c['replied_at'], 0, 16)) ?>
                        </div>
                        <div class="small" style="white-space:pre-wrap;"><?= e($c['admin_reply']) ?></div>
                    </div>
                <?php endif; ?>

                <details>
                    <summary class="small text-danger" style="cursor:pointer;">
                        <i class="fas fa-reply me-1"></i><?= empty($c['admin_reply']) ? 'Reply by email' : 'Send another reply' ?>
                    </summary>
                    <form method="POST" action="contacts.php<?= e(admin_qs()) ?>" class="mt-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="contact_id" value="<?= (int)$c['id'] ?>">
                        <input type="hidden" name="action" value="reply">
                        <textarea name="reply" class="form-control form-control-sm mb-2" rows="4"
                                  placeholder="Write your reply — it will be emailed to <?= e($c['email']) ?>" required></textarea>
                        <button class="btn btn-sm btn-danger"><i class="fas fa-paper-plane me-1"></i>Send Reply</button>
                    </form>
                </details>
            </div>
        <?php endforeach; else: ?>
            <p class="text-secondary text-center py-4 mb-0">No queries match these filters.</p>
        <?php endif; ?>
    </div>
    <?php if ($pages > 1): ?>
        <div class="p-3 d-flex justify-content-between align-items-center border-top">
            <span class="text-secondary small">Page <?= $page ?> of <?= $pages ?></span>
            <?= admin_pagination($page, $pages) ?>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/_footer.php'; ?>
