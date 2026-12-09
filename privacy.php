<?php
require_once "includes/connection.php";
require_once "includes/functions.php";
require_login(); // Keeps it secure, remove this if you want it public

$page_title = "Privacy Policy";
$active_page = ""; // No active link in the sidebar
include("includes/header.php");
?>

<div class="card" style="max-width: 800px; margin: 0 auto;">
    <div class="card-header">
        <h5>Privacy Policy</h5>
        <span class="text-muted" style="font-size: 0.85rem;">Last updated: <?= date('F j, Y') ?></span>
    </div>
    <div class="card-body" style="line-height: 1.8; color: var(--text-muted);">
        <h6 style="color: var(--text-main); font-weight: 600; margin-bottom: 10px;">1. Information We Collect</h6>
        <p>We only collect information that you voluntarily provide to us when you register on the TaskFlow platform, express an interest in obtaining information about us or our products, or otherwise contact us.</p>

        <h6 style="color: var(--text-main); font-weight: 600; margin-top: 24px; margin-bottom: 10px;">2. How We Use Your Information</h6>
        <p>We use personal information collected via our application for a variety of business purposes described below. We process your personal information for these purposes in reliance on our legitimate business interests, in order to enter into or perform a contract with you, with your consent, and/or for compliance with our legal obligations.</p>

        <h6 style="color: var(--text-main); font-weight: 600; margin-top: 24px; margin-bottom: 10px;">3. Will Your Information Be Shared?</h6>
        <p>We only share information with your consent, to comply with laws, to provide you with services, to protect your rights, or to fulfill business obligations.</p>

        <h6 style="color: var(--text-main); font-weight: 600; margin-top: 24px; margin-bottom: 10px;">4. Contact Us</h6>
        <p>If you have questions or comments about this notice, you may email us at support@taskflow.com.</p>
    </div>
</div>

<?php include("includes/footer.php"); ?>