<?php
require_once "includes/connection.php";
require_once "includes/functions.php";
require_login();

$page_title = "Terms of Service";
$active_page = "";
include("includes/header.php");
?>

<div class="card" style="max-width: 800px; margin: 0 auto;">
    <div class="card-header">
        <h5>Terms of Service</h5>
        <span class="text-muted" style="font-size: 0.85rem;">Last updated: <?= date('F j, Y') ?></span>
    </div>
    <div class="card-body" style="line-height: 1.8; color: var(--text-muted);">
        <h6 style="color: var(--text-main); font-weight: 600; margin-bottom: 10px;">1. Agreement to Terms</h6>
        <p>These Terms of Service constitute a legally binding agreement made between you, whether personally or on behalf of an entity, and TaskFlow concerning your access to and use of our application.</p>

        <h6 style="color: var(--text-main); font-weight: 600; margin-top: 24px; margin-bottom: 10px;">2. User Representations</h6>
        <p>By using the application, you represent and warrant that: (1) all registration information you submit will be true, accurate, current, and complete; (2) you will maintain the accuracy of such information and promptly update it as necessary.</p>

        <h6 style="color: var(--text-main); font-weight: 600; margin-top: 24px; margin-bottom: 10px;">3. Prohibited Activities</h6>
        <p>You may not access or use the application for any purpose other than that for which we make the application available. The application may not be used in connection with any commercial endeavors except those that are specifically endorsed or approved by us.</p>

        <h6 style="color: var(--text-main); font-weight: 600; margin-top: 24px; margin-bottom: 10px;">4. Modifications</h6>
        <p>We reserve the right to change, modify, or remove the contents of the application at any time or for any reason at our sole discretion without notice.</p>
    </div>
</div>

<?php include("includes/footer.php"); ?>