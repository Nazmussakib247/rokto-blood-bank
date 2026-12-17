<?php
/**
 * Shared admin panel footer. Closes .main opened in _header.php.
 */
?>
    <div class="text-secondary small text-center mt-4">
        রক্ত — Admin Panel &mdash; Logged in as
        <strong><?= e($admin['name']) ?></strong> &mdash;
        <form method="post" action="logout.php" class="d-inline m-0"><?= csrf_field() ?><button type="submit" class="btn btn-link p-0 text-danger align-baseline">Log out</button></form>
    </div>
</div><!-- /.main -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script nonce="<?= e(csp_nonce()) ?>">
(function () {
    var toggle  = document.getElementById('sidebarToggle');
    var sidebar = document.getElementById('adminSidebar');
    if (toggle && sidebar) {
        toggle.addEventListener('click', function () { sidebar.classList.toggle('show'); });
        document.addEventListener('click', function (ev) {
            if (window.innerWidth > 991) return;
            if (!sidebar.contains(ev.target) && !toggle.contains(ev.target)) {
                sidebar.classList.remove('show');
            }
        });
    }
    // <select data-autosubmit> submits its form on change.
    document.querySelectorAll('select[data-autosubmit]').forEach(function (el) {
        el.addEventListener('change', function () { el.form.submit(); });
    });
    // Confirm any control carrying data-confirm before submitting.
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (ev) {
            if (!window.confirm(el.getAttribute('data-confirm'))) {
                ev.preventDefault();
                ev.stopPropagation();
            }
        });
    });
})();
</script>
</body>
</html>
