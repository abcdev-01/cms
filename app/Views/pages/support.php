<?php require_once dirname(__DIR__) . '/layout/header.php'; ?>

<div class="card" style="max-width: 800px; margin: 0 auto;">
    <div class="card-header">
        <h5>Help &amp; Support</h5>
    </div>
    <div class="card-body">
        <p class="text-muted mb-4">Need help with TaskFlow? Fill out the form below and our team will get back to you within 24 hours.</p>

        <form action="#" method="POST" onsubmit="event.preventDefault(); alert('Support ticket submitted successfully!');">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Subject</label>
                    <input type="text" class="form-control" placeholder="e.g. Bug report, Feature request" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Priority</label>
                    <select class="form-select">
                        <option>Low</option>
                        <option selected>Medium</option>
                        <option>High</option>
                        <option>Critical</option>
                    </select>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label">Message</label>
                <textarea class="form-control" rows="5" placeholder="Please describe your issue in detail..." required></textarea>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-send me-1"></i> Submit Ticket
            </button>
        </form>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/layout/footer.php'; ?>