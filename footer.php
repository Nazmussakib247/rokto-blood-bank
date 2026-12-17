<?php
/**
 * Shared site footer partial. bootstrap.php must already be loaded (it is,
 * via head.php / the page). Uses t() for all visible strings.
 */
if (!function_exists('t')) {
    require_once __DIR__ . '/includes/bootstrap.php';
}
$footerPhone  = setting('contact_phone', '');
$footerEmail  = setting('contact_email', '');
$footerEmerg  = setting('emergency_phone', $footerPhone); // falls back to main phone
$footerAddr   = (string)((current_lang() === 'en' ? setting('contact_address_en', '') : '') ?: setting('contact_address', ''));
$socials      = array_filter([
    'facebook-f'  => setting('facebook_url', ''),
    'twitter'     => setting('twitter_url', ''),
    'instagram'   => setting('instagram_url', ''),
    'linkedin-in' => setting('linkedin_url', ''),
], static fn($url) => is_http_url((string)$url)); // old rows may hold javascript: links
?>
<!-- Footer -->
<footer class="site-footer">
    <div class="container">
        <div class="footer-cta">
            <div>
                <h5><?= te('footer_cta_title') ?></h5>
                <p><?= te('footer_cta_sub') ?></p>
            </div>
            <a href="search.php" class="btn btn-lg"><i class="fas fa-magnifying-glass me-2"></i><?= te('footer_tagline_find') ?></a>
        </div>

        <div class="row g-4">
            <div class="col-lg-4 col-md-12">
                <div class="footer-brand"><span class="brand-mark"><i class="fas fa-droplet"></i></span><?= te('brand') ?></div>
                <p class="footer-about"><?= te('footer_about_text') ?></p>
                <?php if ($socials): ?>
                <div class="social-links">
                    <?php foreach ($socials as $icon => $url): ?>
                        <a href="<?= e($url) ?>" target="_blank" rel="noopener noreferrer"
                           title="<?= e(ucfirst(strtok($icon, '-'))) ?>"><i class="fab fa-<?= e($icon) ?>"></i></a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-2 col-6">
                <h6><?= te('footer_quick_links') ?></h6>
                <ul class="list-unstyled footer-links mb-0">
                    <li><a href="search.php"><?= te('nav_need') ?></a></li>
                    <li><a href="requests.php"><?= te('nav_requests') ?></a></li>
                    <li><a href="register.php"><?= te('nav_donate') ?></a></li>
                    <li><a href="why_donate_blood.php"><?= te('nav_why') ?></a></li>
                </ul>
            </div>

            <div class="col-lg-2 col-6">
                <h6><?= te('footer_help') ?></h6>
                <ul class="list-unstyled footer-links mb-0">
                    <li><a href="about_us.php"><?= te('nav_about') ?></a></li>
                    <li><a href="contact_us.php"><?= te('nav_contact') ?></a></li>
                    <li><a href="privacy_policy.php"><?= te('footer_privacy') ?></a></li>
                    <li><a href="terms.php"><?= te('footer_terms') ?></a></li>
                </ul>
            </div>

            <div class="col-lg-4 col-md-12">
                <h6><?= te('footer_contact_info') ?></h6>
                <?php if ($footerAddr !== ''): ?>
                <div class="contact-line"><i class="fas fa-location-dot"></i><span><?= e($footerAddr) ?></span></div>
                <?php endif; ?>
                <?php if ($footerPhone !== ''): ?>
                <div class="contact-line"><i class="fas fa-phone"></i><a href="tel:<?= e($footerPhone) ?>"><?= e($footerPhone) ?></a></div>
                <?php endif; ?>
                <?php if ($footerEmail !== ''): ?>
                <div class="contact-line"><i class="fas fa-envelope"></i><a href="mailto:<?= e($footerEmail) ?>"><?= e($footerEmail) ?></a></div>
                <?php endif; ?>
                <?php if ($footerEmerg !== '' && $footerEmerg !== $footerPhone): ?>
                <div class="contact-line"><i class="fas fa-triangle-exclamation"></i><span><?= te('footer_emergency') ?> <a href="tel:<?= e($footerEmerg) ?>" class="fw-semibold"><?= e($footerEmerg) ?></a></span></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="footer-bottom d-flex flex-wrap justify-content-between gap-2">
            <span><?= te('footer_copyright', ['year' => gmdate('Y')]) ?></span>
            <span><a href="privacy_policy.php" class="me-3"><?= te('footer_privacy') ?></a><a href="terms.php"><?= te('footer_terms') ?></a></span>
        </div>
    </div>
</footer>

<!-- Floating action buttons -->
<div class="floating-actions">
    <button type="button" class="btn" id="btn-theme"
            title="<?= te('theme_toggle') ?>" aria-label="<?= te('theme_toggle') ?>">
        <i class="fas fa-moon"></i>
    </button>
    <button type="button" class="btn" id="btn-back-to-top"
            title="<?= te('err_back_home') ?>" aria-label="Back to top">
        <i class="fas fa-arrow-up"></i>
    </button>
</div>

<!-- Toast container (populated from PHP flashes + JS) -->
<div class="toast-container position-fixed top-0 end-0 p-3" id="toastHost" style="z-index:1090;"></div>


<script nonce="<?= e(csp_nonce()) ?>">
(function () {
    // ---------- Confirm dialogs ----------
    // <form data-confirm="..."> asks on submit, <button data-confirm="..."> on click.
    // (Replaces inline onsubmit/onclick, which the CSP no longer allows.)
    document.querySelectorAll('form[data-confirm]').forEach(function (f) {
        f.addEventListener('submit', function (ev) {
            if (!window.confirm(f.getAttribute('data-confirm'))) ev.preventDefault();
        });
    });
    document.querySelectorAll('button[data-confirm], a[data-confirm]').forEach(function (b) {
        b.addEventListener('click', function (ev) {
            if (!window.confirm(b.getAttribute('data-confirm'))) ev.preventDefault();
        });
    });

    // ---------- Back to top ----------
    var topBtn = document.getElementById('btn-back-to-top');
    if (topBtn) {
        window.addEventListener('scroll', function () {
            var scrolled = document.documentElement.scrollTop > 200 || document.body.scrollTop > 200;
            topBtn.style.display = scrolled ? 'flex' : 'none';
        }, { passive: true });
        topBtn.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    // ---------- Theme toggle (persisted in localStorage) ----------
    var themeBtn = document.getElementById('btn-theme');
    var root     = document.documentElement;

    function applyTheme(theme) {
        root.setAttribute('data-theme', theme);
        if (themeBtn) {
            themeBtn.innerHTML = theme === 'dark'
                ? '<i class="fas fa-sun"></i>'
                : '<i class="fas fa-moon"></i>';
        }
    }

    var stored = null;
    try { stored = localStorage.getItem('theme'); } catch (e) {}
    if (!stored && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
        stored = 'dark';
    }
    applyTheme(stored === 'dark' ? 'dark' : 'light');

    if (themeBtn) {
        themeBtn.addEventListener('click', function () {
            var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            applyTheme(next);
            try { localStorage.setItem('theme', next); } catch (e) {}
        });
    }

    // ---------- Toasts ----------
    var host = document.getElementById('toastHost');
    var ICONS = { success: 'fa-circle-check text-success', error: 'fa-circle-exclamation text-danger',
                  warning: 'fa-triangle-exclamation text-warning', info: 'fa-circle-info text-info' };

    window.showToast = function (message, type) {
        if (!host || !window.bootstrap) return;
        type = ICONS[type] ? type : 'info';
        var el = document.createElement('div');
        el.className = 'toast align-items-center border-0 shadow-sm';
        el.setAttribute('role', 'alert');
        el.setAttribute('aria-live', 'polite');
        el.setAttribute('aria-atomic', 'true');
        el.innerHTML =
            '<div class="d-flex">' +
              '<div class="toast-body d-flex align-items-center gap-2">' +
                '<i class="fas ' + ICONS[type] + '"></i>' +
                '<span></span>' +
              '</div>' +
              '<button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>' +
            '</div>';
        el.querySelector('span').textContent = message;   // textContent = XSS-safe
        host.appendChild(el);
        var t = new bootstrap.Toast(el, { delay: 5000 });
        t.show();
        el.addEventListener('hidden.bs.toast', function () { el.remove(); });
    };

    // Convert server-rendered flash alerts into toasts, then hide the originals.
    document.querySelectorAll('.alert-dismissible[data-toastable]').forEach(function (al) {
        var map = { 'alert-success': 'success', 'alert-danger': 'error',
                    'alert-warning': 'warning', 'alert-info': 'info' };
        var type = 'info';
        Object.keys(map).forEach(function (cls) { if (al.classList.contains(cls)) type = map[cls]; });
        var btn = al.querySelector('.btn-close');
        if (btn) btn.remove();
        window.showToast(al.textContent.trim(), type);
        al.remove();
    });
})();
</script>
