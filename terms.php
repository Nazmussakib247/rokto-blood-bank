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
    $metaTitle       = t('terms_page_title');
    $metaDescription = t('meta_desc_terms');
    include __DIR__ . '/includes/page_head.php';
    ?>
</head>
<body>
<?php include 'head.php'; ?>

<section class="page-hero">
    <div class="container">
        <h1 class="mb-2"><i class="fas fa-file-contract"></i><?= te('terms_page_title') ?></h1>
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
                        <li class="mb-2"><a href="#what">1. What this service is</a></li>
                        <li class="mb-2"><a href="#medical">2. Not medical advice</a></li>
                        <li class="mb-2"><a href="#eligibility">3. Who may register</a></li>
                        <li class="mb-2"><a href="#accurate">4. Accurate information</a></li>
                        <li class="mb-2"><a href="#conduct">5. Acceptable use</a></li>
                        <li class="mb-2"><a href="#nomoney">6. No payment for blood</a></li>
                        <li class="mb-2"><a href="#safety">7. Meeting safely</a></li>
                        <li class="mb-2"><a href="#content">8. Your content</a></li>
                        <li class="mb-2"><a href="#suspension">9. Suspension</a></li>
                        <li class="mb-2"><a href="#liability">10. Liability</a></li>
                        <li class="mb-2"><a href="#availability">11. Availability</a></li>
                        <li><a href="#contact">12. Contact</a></li>
                    </ul>
                </div>
            </div>

            <div class="col-lg-9">
                <div class="legal-card">
                    <p class="lead">
                        By using <?= e($siteName) ?> you agree to these terms. Please read them — particularly the
                        sections on medical responsibility and personal safety.
                    </p>

                    <h2 id="what">1. What this service is</h2>
                    <p>
                        <?= e($siteName) ?> is a free, volunteer-run <strong>directory</strong>. It helps people who need
                        blood find volunteers nearby who share their blood group. That is all it does.
                    </p>
                    <p>We are <strong>not</strong>:</p>
                    <ul>
                        <li>A blood bank, hospital, clinic, or licensed medical facility.</li>
                        <li>A party to any arrangement between a donor and a recipient.</li>
                        <li>A collector, tester, storer, or transporter of blood.</li>
                    </ul>
                    <p>
                        Actual donation must always happen at a licensed medical facility, which is responsible for
                        screening, testing, and handling the blood.
                    </p>

                    <h2 id="medical">2. This is not medical advice</h2>
                    <p>
                        Nothing on this site is medical advice. The eligibility calculator applies a simple waiting
                        period between donations — it is a convenience, not a medical clearance. Being marked
                        "eligible" here does <strong>not</strong> mean you are medically fit to donate.
                    </p>
                    <p>
                        Only a qualified medical professional at the collection centre can decide whether you may
                        safely donate. Always follow their assessment over anything shown here.
                    </p>

                    <h2 id="eligibility">3. Who may register</h2>
                    <p>To register as a donor you must:</p>
                    <ul>
                        <li>Be between 18 and 60 years old.</li>
                        <li>Provide a working email address and a valid Bangladeshi mobile number.</li>
                        <li>Register yourself only — never create an account for someone else without their explicit consent.</li>
                        <li>Hold one account only.</li>
                    </ul>

                    <h2 id="accurate">4. Keep your information accurate</h2>
                    <p>
                        A wrong blood group in an emergency is dangerous. You agree to keep your blood group, contact
                        details, and last-donation date current, and to switch off <em>"Available to donate"</em> whenever
                        you are temporarily unable to donate — for example during illness, pregnancy, or travel.
                    </p>

                    <h2 id="conduct">5. Acceptable use</h2>
                    <p>You must not:</p>
                    <ul>
                        <li>Harass, threaten, deceive, or spam other users.</li>
                        <li>Use donor contact details for marketing, recruitment, political campaigning, or any purpose other than arranging a blood donation.</li>
                        <li>Scrape, bulk-download, or republish the donor directory.</li>
                        <li>Post false blood requests or impersonate a patient, family member, or medical professional.</li>
                        <li>Attempt to bypass rate limits, access other users' accounts, or probe the site for vulnerabilities without permission.</li>
                        <li>Upload anything unlawful, or any image that is not a photograph of yourself.</li>
                    </ul>

                    <h2 id="nomoney">6. No payment for blood</h2>
                    <p>
                        Blood donation on this platform is <strong>voluntary and unpaid</strong>. Buying or selling blood is
                        prohibited here, and is unlawful in Bangladesh. Requesting or offering payment for a donation is
                        grounds for immediate and permanent removal. Reimbursing a donor's actual travel costs is not
                        payment for blood and is acceptable.
                    </p>

                    <h2 id="safety">7. Meeting safely</h2>
                    <p>
                        We do not verify identities beyond confirming an email address. We do not run background checks
                        or confirm anyone's blood group. Please:
                    </p>
                    <ul>
                        <li>Arrange to meet only at a hospital or licensed collection centre — never at a private address.</li>
                        <li>Be sceptical of anyone who pressures you, asks for money, or wants to meet somewhere unusual.</li>
                        <li>Tell someone you trust where you are going.</li>
                        <li>Report suspicious behaviour using the report button on the user's profile or in chat.</li>
                    </ul>

                    <h2 id="content">8. Your content</h2>
                    <p>
                        You keep ownership of what you post — messages, request details, and your profile photo. By
                        posting it you grant us permission to store and display it as needed to operate the service.
                        You are responsible for what you post, and you confirm you have the right to post it.
                    </p>

                    <h2 id="suspension">9. Suspension and removal</h2>
                    <p>
                        We may block an account or remove content, without prior notice, where we reasonably believe
                        these terms have been broken or that a user poses a risk to others. You may delete your own
                        account at any time from your dashboard.
                    </p>

                    <h2 id="liability">10. Limitation of liability</h2>
                    <p>
                        The service is provided "as is", without warranties of any kind. To the fullest extent permitted
                        by law, <?= e($siteName) ?> and its operators are not liable for:
                    </p>
                    <ul>
                        <li>The accuracy of any information a user provides, including blood group.</li>
                        <li>Anything that happens between users, online or in person.</li>
                        <li>Any medical outcome relating to a donation or transfusion.</li>
                        <li>Whether a donor is found in time, or at all.</li>
                        <li>Any loss arising from service downtime or data loss.</li>
                    </ul>
                    <p class="fw-semibold">
                        In a medical emergency, contact a hospital or licensed blood bank directly. Do not rely on this
                        site as your only route to blood.
                    </p>

                    <h2 id="availability">11. Service availability</h2>
                    <p>
                        This is a volunteer project offered free of charge. We do not guarantee uptime, and we may change,
                        suspend, or discontinue any part of it at any time. Email delivery depends on third-party
                        providers and is not guaranteed.
                    </p>

                    <h2 id="contact">12. Contact</h2>
                    <p>
                        Questions about these terms:
                        <?php if ($cEmail !== ''): ?>
                            email <a href="mailto:<?= e($cEmail) ?>"><?= e($cEmail) ?></a>, or use our
                            <a href="contact_us.php">contact form</a>.
                        <?php else: ?>
                            please use our <a href="contact_us.php">contact form</a>.
                        <?php endif; ?>
                    </p>

                    <hr class="my-4">
                    <p class="small text-secondary mb-0">
                        These terms are governed by the laws of Bangladesh. See also our
                        <a href="privacy_policy.php">Privacy Policy</a>.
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
