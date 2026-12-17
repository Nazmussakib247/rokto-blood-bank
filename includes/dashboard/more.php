<?php
// Dashboard tab: more. Included by dashboard.php, which sets every variable used here.
?>
<h4 class="mb-4"><?= te('tab_more') ?></h4>
<div class="list-group">
    <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" href="messages.php">
        <span><i class="fas fa-comments me-2 text-danger"></i><?= te('link_conversations') ?></span><i class="fas fa-chevron-right text-secondary"></i></a>
    <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" href="requests.php">
        <span><i class="fas fa-hand-holding-medical me-2 text-danger"></i><?= te('requests_title') ?></span><i class="fas fa-chevron-right text-secondary"></i></a>
    <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" href="notifications.php">
        <span><i class="fas fa-bell me-2 text-danger"></i><?= te('notif_title') ?></span><i class="fas fa-chevron-right text-secondary"></i></a>
</div>
