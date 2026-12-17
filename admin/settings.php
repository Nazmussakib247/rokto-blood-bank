<?php
/**
 * Admin — site settings, donation cooldowns, and admin password change.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin.php';
require_admin();

$adminId = (int)current_user_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    // Until the temporary password is replaced, only the password form works.
    if (setting('admin_must_change_password', '0') === '1' && $action !== 'password') {
        flash('error', 'Please change your temporary password first.');
        redirect('settings.php');
    }

    // ---------------------------------------------------------------- site
    if ($action === 'site') {
        $keys = [
            'site_name', 'contact_phone', 'contact_email', 'emergency_phone',
            'contact_address', 'contact_address_en', 'facebook_url', 'twitter_url', 'instagram_url', 'linkedin_url',
        ];
        foreach ($keys as $k) {
            $val = trim($_POST[$k] ?? '');
            if (str_ends_with($k, '_url') && $val !== '' && !is_http_url($val)) {
                flash('error', 'Invalid URL for ' . str_replace('_', ' ', $k) . '.');
                redirect('settings.php');
            }
            if ($k === 'contact_email' && $val !== '' && !validate_email($val)) {
                flash('error', 'Invalid contact email address.');
                redirect('settings.php');
            }
            setting_save($k, $val);
        }
        setting_save('notify_donors_email', isset($_POST['notify_donors_email']) ? '1' : '0');
        admin_log('settings.site');
        flash('success', 'Site settings saved.');
        redirect('settings.php');
    }

    // ------------------------------------------------------------ cooldown
    if ($action === 'cooldown') {
        foreach (['cooldown_days_male' => 90, 'cooldown_days_female' => 120, 'cooldown_days_other' => 120] as $k => $def) {
            $v = (int)($_POST[$k] ?? $def);
            if ($v < 30 || $v > 365) {
                flash('error', 'Cooldown days must be between 30 and 365.');
                redirect('settings.php');
            }
            setting_save($k, (string)$v);
        }
        admin_log('settings.cooldown');
        flash('success', 'Eligibility cooldowns saved.');
        redirect('settings.php');
    }

    // ------------------------------------------------------------ password
    if ($action === 'password') {
        $current = (string)($_POST['current_password'] ?? '');
        $new     = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        $me      = row('SELECT password_hash FROM users WHERE id = ?', [$adminId]);

        if (!$me || !password_verify($current, $me['password_hash'])) {
            flash('error', 'Current password is incorrect.');
        } elseif (strlen($new) < 8) {
            flash('error', 'New password must be at least 8 characters.');
        } elseif ($new !== $confirm) {
            flash('error', 'New passwords do not match.');
        } elseif ($new === $current) {
            flash('error', 'New password must be different from the current one.');
        } else {
            q('UPDATE users SET password_hash = ? WHERE id = ?',
              [password_hash($new, PASSWORD_BCRYPT), $adminId]);
            admin_log('admin.password_change', 'user', $adminId);
            setting_save('admin_must_change_password', '0');
            // Keep this session valid: its fingerprint must follow the new hash.
            remember_password_fingerprint(row('SELECT password_hash FROM users WHERE id = ?', [$adminId])['password_hash']);
            flash('success', 'Your password has been changed.');
        }
        redirect('settings.php');
    }

    // --------------------------------------------------------- new admin
    if ($action === 'add_admin') {
        $name  = trim($_POST['new_name'] ?? '');
        $email = trim($_POST['new_email'] ?? '');
        $phone = trim($_POST['new_phone'] ?? '');
        $pass  = (string)($_POST['new_admin_password'] ?? '');

        if ($name === '' || !validate_email($email) || !validate_bd_phone($phone) || strlen($pass) < 8) {
            flash('error', 'Provide a name, valid email, valid 11-digit phone, and an 8+ character password.');
        } elseif (row('SELECT id FROM users WHERE email = ? OR phone = ?', [$email, $phone])) {
            flash('error', 'That email or phone is already registered.');
        } else {
            $newId = (int)insert(
                "INSERT INTO users (role, name, email, phone, password_hash, gender, email_verified_at)
                 VALUES ('admin', ?, ?, ?, ?, 'other', UTC_TIMESTAMP())",
                [$name, $email, $phone, password_hash($pass, PASSWORD_BCRYPT)]
            );
            admin_log('admin.create', 'user', $newId, $email);
            flash('success', 'New admin created: ' . $email);
        }
        redirect('settings.php');
    }
}

$admins = all("SELECT id, name, email, phone, created_at FROM users WHERE role='admin' ORDER BY id ASC");

$pageTitle = 'Settings';
$navActive = 'settings';
include __DIR__ . '/_header.php';

/** Small helper to print a settings value into a form field. */
$sv = static fn(string $k, string $d = ''): string => e(setting($k, $d) ?? '');
?>

<?php if (setting('admin_must_change_password', '0') === '1'): ?>
    <div class="alert alert-warning"><i class="fas fa-key me-1"></i>
        You are using a temporary password. Change it below before using the rest of the admin panel.</div>
<?php endif; ?>

<div class="row g-3">
    <!-- Site settings -->
    <div class="col-lg-7">
        <div class="section-card mb-3">
            <div class="card-header"><i class="fas fa-globe me-2 text-danger"></i>Site &amp; Contact Details</div>
            <form method="POST" action="settings.php" class="p-3">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="site">
                <div class="row g-3">
                    <div class="col-md-12">
                        <label class="form-label small mb-1">Site Name</label>
                        <input type="text" name="site_name" class="form-control form-control-sm"
                               maxlength="120" value="<?= $sv('site_name', 'রক্ত') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small mb-1">Contact Phone</label>
                        <input type="text" name="contact_phone" class="form-control form-control-sm"
                               placeholder="+880-1700-000000" value="<?= $sv('contact_phone') ?>">
                        <div class="form-text" style="font-size:.75rem;">Shown in the footer and contact page. Leave blank to hide.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small mb-1">Emergency Phone</label>
                        <input type="text" name="emergency_phone" class="form-control form-control-sm"
                               placeholder="+880-1700-000000" value="<?= $sv('emergency_phone') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small mb-1">Contact Email</label>
                        <input type="email" name="contact_email" class="form-control form-control-sm"
                               placeholder="info@example.com" value="<?= $sv('contact_email') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small mb-1">Contact Address</label>
                        <input type="text" name="contact_address" class="form-control form-control-sm"
                               maxlength="255" value="<?= $sv('contact_address') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small mb-1">Contact Address (English)</label>
                        <input type="text" name="contact_address_en" class="form-control form-control-sm"
                               maxlength="255" placeholder="Shown on the English site" value="<?= $sv('contact_address_en') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small mb-1">Facebook URL</label>
                        <input type="url" name="facebook_url" class="form-control form-control-sm" value="<?= $sv('facebook_url') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small mb-1">Twitter / X URL</label>
                        <input type="url" name="twitter_url" class="form-control form-control-sm" value="<?= $sv('twitter_url') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small mb-1">Instagram URL</label>
                        <input type="url" name="instagram_url" class="form-control form-control-sm" value="<?= $sv('instagram_url') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small mb-1">LinkedIn URL</label>
                        <input type="url" name="linkedin_url" class="form-control form-control-sm" value="<?= $sv('linkedin_url') ?>">
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="notify_donors_email"
                                   name="notify_donors_email" <?= setting('notify_donors_email', '1') === '1' ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="notify_donors_email">
                                Email matching donors when a new blood request is posted
                            </label>
                        </div>
                    </div>
                </div>
                <button class="btn btn-danger btn-sm mt-3"><i class="fas fa-save me-1"></i>Save Settings</button>
            </form>
        </div>

        <!-- Cooldowns -->
        <div class="section-card mb-3">
            <div class="card-header"><i class="fas fa-hourglass-half me-2 text-warning"></i>Donation Eligibility Cooldowns</div>
            <form method="POST" action="settings.php" class="p-3">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="cooldown">
                <p class="small text-secondary">
                    Days a donor must wait after donating before appearing in search again. WHO guidance is 90 days
                    for men and 120 for women.
                </p>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small mb-1">Male</label>
                        <input type="number" name="cooldown_days_male" class="form-control form-control-sm"
                               min="30" max="365" value="<?= $sv('cooldown_days_male', '90') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small mb-1">Female</label>
                        <input type="number" name="cooldown_days_female" class="form-control form-control-sm"
                               min="30" max="365" value="<?= $sv('cooldown_days_female', '120') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small mb-1">Other</label>
                        <input type="number" name="cooldown_days_other" class="form-control form-control-sm"
                               min="30" max="365" value="<?= $sv('cooldown_days_other', '120') ?>">
                    </div>
                </div>
                <button class="btn btn-danger btn-sm mt-3"><i class="fas fa-save me-1"></i>Save Cooldowns</button>
            </form>
        </div>
    </div>

    <!-- Right column -->
    <div class="col-lg-5">
        <!-- Change my password -->
        <div class="section-card mb-3">
            <div class="card-header"><i class="fas fa-key me-2 text-danger"></i>Change My Password</div>
            <form method="POST" action="settings.php" class="p-3">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="password">
                <div class="mb-2">
                    <label class="form-label small mb-1">Current Password</label>
                    <input type="password" name="current_password" class="form-control form-control-sm" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small mb-1">New Password</label>
                    <input type="password" name="new_password" class="form-control form-control-sm" minlength="8" required>
                    <div class="form-text" style="font-size:.75rem;">At least 8 characters.</div>
                </div>
                <div class="mb-2">
                    <label class="form-label small mb-1">Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control form-control-sm" minlength="8" required>
                </div>
                <button class="btn btn-danger btn-sm mt-2"><i class="fas fa-key me-1"></i>Change Password</button>
            </form>
        </div>

        <!-- Admin accounts -->
        <div class="section-card mb-3">
            <div class="card-header"><i class="fas fa-user-shield me-2 text-dark"></i>Admin Accounts (<?= count($admins) ?>)</div>
            <div class="p-3">
                <?php foreach ($admins as $a): ?>
                    <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                        <div>
                            <div class="small fw-semibold">
                                <?= e($a['name']) ?>
                                <?php if ((int)$a['id'] === $adminId): ?>
                                    <span class="badge bg-danger badge-group ms-1">you</span>
                                <?php endif; ?>
                            </div>
                            <div class="text-secondary" style="font-size:.75rem;"><?= e($a['email']) ?></div>
                        </div>
                        <span class="text-secondary" style="font-size:.7rem;">
                            since <?= e(substr((string)$a['created_at'], 0, 10)) ?>
                        </span>
                    </div>
                <?php endforeach; ?>

                <details class="mt-3">
                    <summary class="small text-danger" style="cursor:pointer;">
                        <i class="fas fa-user-plus me-1"></i>Add a new admin
                    </summary>
                    <form method="POST" action="settings.php" class="mt-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_admin">
                        <input type="text" name="new_name" class="form-control form-control-sm mb-2"
                               placeholder="Full name" maxlength="120" required>
                        <input type="email" name="new_email" class="form-control form-control-sm mb-2"
                               placeholder="Email address" maxlength="190" required>
                        <input type="text" name="new_phone" class="form-control form-control-sm mb-2"
                               placeholder="01712345678" pattern="01[3-9][0-9]{8}" maxlength="11" required>
                        <input type="password" name="new_admin_password" class="form-control form-control-sm mb-2"
                               placeholder="Password (8+ characters)" minlength="8" required>
                        <button class="btn btn-sm btn-outline-danger" data-confirm="Create this admin account?">
                            <i class="fas fa-user-plus me-1"></i>Create Admin
                        </button>
                    </form>
                </details>
            </div>
        </div>

        <!-- Environment info -->
        <div class="section-card">
            <div class="card-header"><i class="fas fa-server me-2 text-secondary"></i>Environment</div>
            <div class="p-3 small">
                <div class="d-flex justify-content-between border-bottom py-1">
                    <span class="text-secondary">App environment</span>
                    <span class="badge bg-<?= APP_ENV === 'prod' ? 'success' : 'warning text-dark' ?> badge-group"><?= e(APP_ENV) ?></span>
                </div>
                <div class="d-flex justify-content-between border-bottom py-1">
                    <span class="text-secondary">PHP version</span><span><?= e(PHP_VERSION) ?></span>
                </div>
                <div class="d-flex justify-content-between border-bottom py-1">
                    <span class="text-secondary">Base URL</span><span class="text-truncate ms-2"><?= e(BASE_URL ?: '—') ?></span>
                </div>
                <div class="d-flex justify-content-between py-1">
                    <span class="text-secondary">Email transport</span>
                    <span><?= SMTP_HOST !== '' ? e(SMTP_HOST) : '<span class="text-warning">log file (dev)</span>' ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/_footer.php'; ?>
