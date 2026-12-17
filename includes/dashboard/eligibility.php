<?php
// Dashboard tab: eligibility. Included by dashboard.php, which sets every variable used here.
?>
<h4 class="mb-4"><?= te('eligibility_title') ?></h4>
<?php if ($elig['eligible']): ?>
    <div class="alert elig-ok bg-white">
        <h5 class="text-success"><i class="fas fa-circle-check me-2"></i><?= te('elig_eligible') ?></h5>
        <p class="mb-0 text-secondary"><?= $elig['days_since']===null ? te('elig_never') : te('elig_eligible_since',['days'=>(int)$elig['days_since']]) ?></p>
    </div>
<?php else: ?>
    <div class="alert elig-wait bg-white">
        <h5 class="text-warning-emphasis"><i class="fas fa-hourglass-half me-2"></i><?= te('elig_not_eligible') ?></h5>
        <p class="text-secondary"><?= te('elig_not_text',['since'=>(int)$elig['days_since'],'remaining'=>(int)$elig['days_remaining'],'date'=>e($elig['next_eligible_date'])]) ?></p>
        <div class="progress" role="progressbar" style="height:16px;"><div class="progress-bar bg-danger" style="width: <?= (int)$elig['progress_pct'] ?>%"><?= (int)$elig['progress_pct'] ?>%</div></div>
        <div class="form-text mt-1"><?= te('elig_progress_label',['done'=>(int)$elig['days_since'],'total'=>(int)$elig['cooldown_days']]) ?></div>
    </div>
<?php endif; ?>
