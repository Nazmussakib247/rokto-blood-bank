<?php
require_once __DIR__ . '/includes/bootstrap.php';
$active = '';

$siteName = setting('site_name', 'রক্ত');
$cEmail   = setting('contact_email', '');
$updated  = '30 July 2026';
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
    <?php
    $metaTitle       = t('privacy_page_title');
    $metaDescription = t('meta_desc_privacy');
    include __DIR__ . '/includes/page_head.php';
    ?>
</head>
<body>
<?php include 'head.php'; ?>

<section class="page-hero">
    <div class="container">
        <h1 class="mb-2"><i class="fas fa-shield-halved"></i><?= te('privacy_page_title') ?></h1>
        <p class="mb-0 opacity-75"><?= te('legal_last_updated', ['date' => $updated]) ?></p>
    </div>
</section>

<section class="legal-body">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-3">
                <div class="legal-card toc" style="padding:24px;">
                    <h6 class="fw-bold mb-3">Contents</h6>
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2"><a href="#collect">1. What we collect</a></li>
                        <li class="mb-2"><a href="#why">2. Why we collect it</a></li>
                        <li class="mb-2"><a href="#visible">3. What others can see</a></li>
                        <li class="mb-2"><a href="#control">4. Your controls</a></li>
                        <li class="mb-2"><a href="#retain">5. Retention</a></li>
                        <li class="mb-2"><a href="#security">6. Security</a></li>
                        <li class="mb-2"><a href="#third">7. Third parties</a></li>
                        <li class="mb-2"><a href="#cookies">8. Cookies</a></li>
                        <li class="mb-2"><a href="#children">9. Age limits</a></li>
                        <li class="mb-2"><a href="#rights">10. Your rights</a></li>
                        <li><a href="#contact">11. Contact</a></li>
                    </ul>
                </div>
            </div>

            <div class="col-lg-9">
                <div class="legal-card">
                    <p class="lead">
                        <?= e($siteName) ?> is a volunteer blood donor registry. This policy explains what personal
                        data we hold, why we hold it, who can see it, and how you stay in control of it.
                    </p>

                    <h2 id="collect">1. What we collect</h2>
                    <p>When you register as a donor we ask for:</p>
                    <ul>
                        <li><strong>Identity</strong> — your name, gender, and date of birth (to confirm you are between 18 and 60).</li>
                        <li><strong>Contact</strong> — your email address and Bangladeshi mobile number.</li>
                        <li><strong>Medical (limited)</strong> — your blood group and the date of your most recent donation. We do not collect diagnoses, test results, or any other health records.</li>
                        <li><strong>Location</strong> — district, upazila, and optionally union, ward, and street address.</li>
                        <li><strong>Optional</strong> — a profile photo, if you choose to upload one.</li>
                    </ul>
                    <p>
                        We also automatically record your IP address for a limited period to enforce rate limits and
                        prevent abuse. We do not use analytics trackers, advertising pixels, or third-party profiling.
                    </p>

                    <h2 id="why">2. Why we collect it</h2>
                    <ul>
                        <li>To let patients and their families find a compatible donor nearby.</li>
                        <li>To verify your email address so the registry stays trustworthy.</li>
                        <li>To calculate whether you are currently eligible to donate, so nobody is contacted too soon after their last donation.</li>
                        <li>To notify you when someone near you needs your blood group.</li>
                        <li>To protect the service from spam, scraping, and abuse.</li>
                    </ul>
                    <p>
                        We never sell your data, and we never share it with advertisers, insurers, employers, or data brokers.
                    </p>

                    <h2 id="visible">3. What others can see</h2>
                    <p>Search results and your public donor profile show:</p>
                    <ul>
                        <li>Your name, blood group, and district — always visible.</li>
                        <li>Your area (upazila / union / ward) — only if you leave <em>"Show my address publicly"</em> switched on.</li>
                        <li>Your phone number — only if you leave <em>"Show my phone number publicly"</em> switched on, <strong>and</strong> only to people who are logged in. Guests never see phone numbers.</li>
                        <li>An approximate indication of when you last donated (for example "a few months ago") — never the exact date.</li>
                    </ul>
                    <p>
                        Your email address, exact date of birth, exact last-donation date, and street address are
                        <strong>never</strong> shown publicly. If you switch your phone number off, people can still reach
                        you through in-app chat, so you stay contactable without exposing your number.
                    </p>

                    <h2 id="control">4. Your controls</h2>
                    <p>From your dashboard you can, at any time:</p>
                    <ul>
                        <li>Hide your phone number or address from public view.</li>
                        <li>Switch off <em>"Available to donate"</em> to remove yourself from all search results entirely.</li>
                        <li>Edit or delete any of your details, including your profile photo.</li>
                        <li>Block or report another user.</li>
                        <li>Delete your account permanently.</li>
                    </ul>

                    <h2 id="retain">5. How long we keep it</h2>
                    <ul>
                        <li><strong>Your account data</strong> — until you delete your account.</li>
                        <li><strong>Account deletion</strong> — removes your profile, donation history, messages, blood requests, and profile photo immediately and irreversibly.</li>
                        <li><strong>IP records for rate limiting</strong> — automatically purged after 24 hours.</li>
                        <li><strong>One-time verification codes</strong> — deleted as soon as they are used or expire.</li>
                    </ul>

                    <h2 id="security">6. How we protect it</h2>
                    <ul>
                        <li>Passwords are hashed with bcrypt. We cannot read your password, and neither can anyone who obtains the database.</li>
                        <li>One-time codes are hashed before storage and consumed on first use.</li>
                        <li>All database access uses parameterised queries, so there is no SQL injection surface.</li>
                        <li>Every state-changing form is protected by a CSRF token.</li>
                        <li>Session cookies are <code>HttpOnly</code> and <code>SameSite=Lax</code>, and marked <code>Secure</code> over HTTPS.</li>
                        <li>Uploaded images are re-encoded server-side, which strips metadata and any embedded payload.</li>
                    </ul>
                    <p>
                        No system is perfectly secure. If you discover a vulnerability, please report it to us privately
                        rather than disclosing it publicly.
                    </p>

                    <h2 id="third">7. Third parties</h2>
                    <p>
                        We use an SMTP email provider to deliver verification codes, password resets, and blood-request
                        alerts. Your email address and the message content pass through that provider. Bootstrap and
                        Font Awesome are loaded from public CDNs, which means those CDNs see your IP address as part of
                        serving the stylesheet — a standard consequence of using a CDN, and they receive no personal data
                        from us.
                    </p>

                    <h2 id="cookies">8. Cookies</h2>
                    <p>We use only what the site needs to function:</p>
                    <ul>
                        <li><strong>Session cookie</strong> — keeps you logged in. Expires when you close your browser or log out.</li>
                        <li><strong>Language preference</strong> — remembers whether you chose Bangla or English.</li>
                        <li><strong>Theme preference</strong> — remembers light or dark mode, stored in your browser only.</li>
                    </ul>
                    <p>There are no advertising or tracking cookies.</p>

                    <h2 id="children">9. Age limits</h2>
                    <p>
                        Registration requires you to be between 18 and 60 years old, in line with blood donation
                        guidelines. We do not knowingly collect data from anyone under 18. If you believe a minor has
                        registered, contact us and we will remove the account.
                    </p>

                    <h2 id="rights">10. Your rights</h2>
                    <p>You can ask us to:</p>
                    <ul>
                        <li>Show you a copy of the data we hold about you.</li>
                        <li>Correct anything inaccurate.</li>
                        <li>Delete your account and all associated data.</li>
                        <li>Stop sending you blood-request notifications.</li>
                    </ul>
                    <p>Most of these you can do yourself from your dashboard, immediately and without asking us.</p>

                    <h2 id="contact">11. Contact us</h2>
                    <p>
                        Questions about this policy, or about your data:
                        <?php if ($cEmail !== ''): ?>
                            email <a href="mailto:<?= e($cEmail) ?>"><?= e($cEmail) ?></a>, or use our
                            <a href="contact_us.php">contact form</a>.
                        <?php else: ?>
                            please use our <a href="contact_us.php">contact form</a>.
                        <?php endif; ?>
                    </p>

                    <hr class="my-4">
                    <p class="small text-secondary mb-0">
                        This policy may be updated as the service changes. Material changes will be announced on the
                        site. Continuing to use <?= e($siteName) ?> after a change means you accept the updated policy.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
