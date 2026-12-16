<?php

/** 
 * @var array $recent_tasks
 * @var array $chart_labels
 * @var array $chart_counts
 * @var array $chart_colors
 * @var string $user_role
 * @var int $total_projects
 * @var int $total_tasks
 * @var int $completed
 * @var int $pending
 */
require_once dirname(__DIR__) . '/layout/header.php';
?>

<?php if (isset($_SESSION['flash'])): ?>
    <div class='alert alert-<?= $_SESSION['flash']['type'] ?> alert-dismissible fade show' role='alert'>
        <?= $_SESSION['flash']['message'] ?>
        <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
    </div>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>

<div class="quick-actions">
    <h5>Quick Actions</h5>
    <p>Frequently used functions</p>
    <div class="action-buttons">
        <?php if ($user_role !== 'Worker'): ?>
            <a href="<?= BASE_URL ?>projects" class="btn-pill"><i class="bi bi-folder-plus"></i> New Project</a>
            <a href="<?= BASE_URL ?>tasks" class="btn-pill"><i class="bi bi-plus-square"></i> Add Task</a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>progress" class="btn-pill"><i class="bi bi-arrow-repeat"></i> Update Progress</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-header"><i class="bi bi-folder-fill"></i> Total Projects</div>
        <h3 class="stat-value"><?= htmlspecialchars($total_projects) ?></h3>
        <div class="stat-trend positive"><i class="bi bi-graph-up-arrow"></i> Active projects</div>
    </div>
    <div class="stat-card">
        <div class="stat-header"><i class="bi bi-list-task"></i> <?= $user_role === 'Worker' ? 'My Tasks' : 'Total Tasks' ?></div>
        <h3 class="stat-value"><?= htmlspecialchars($total_tasks) ?></h3>
        <div class="stat-trend positive"><i class="bi bi-graph-up-arrow"></i> In the system</div>
    </div>
    <div class="stat-card">
        <div class="stat-header"><i class="bi bi-check-circle-fill"></i> Completed</div>
        <h3 class="stat-value"><?= htmlspecialchars($completed) ?></h3>
        <div class="stat-trend positive"><i class="bi bi-graph-up-arrow"></i> Tasks finished</div>
    </div>
    <div class="stat-card">
        <div class="stat-header"><i class="bi bi-clock-fill"></i> Pending</div>
        <h3 class="stat-value"><?= htmlspecialchars($pending) ?></h3>
        <div class="stat-trend"><i class="bi bi-dash"></i> Needs attention</div>
    </div>
</div>

<div class="dashboard-grid">
    <div class="card">
        <div class="card-header">
            <h5><?= $user_role === 'Worker' ? 'My Recent Tasks' : 'Recent Tasks' ?></h5>
            <a href="<?= BASE_URL ?>tasks" class="btn btn-outline">View All</a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Task</th>
                            <th>Project</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($recent_tasks) === 0): ?>
                            <tr>
                                <td colspan="3" class="text-center py-4 text-muted">No tasks yet</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recent_tasks as $row): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($row['task_title']) ?></strong></td>
                                    <td><?= htmlspecialchars($row['project_name'] ?? '—') ?></td>
                                    <td><span class="badge <?= strtolower($row['status']) ?>"><?= htmlspecialchars($row['status']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h5>Task Analytics</h5>
        </div>
        <div class="card-body d-flex justify-content-center align-items-center">
            <div style="width: 100%; max-width: 250px;">
                <canvas id="taskChart"></canvas>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const ctx = document.getElementById('taskChart').getContext('2d');

        function getLegendColor() {
            return document.documentElement.getAttribute('data-theme') === 'dark' ?
                '#a0a0a0' :
                '#737373';
        }

        const chart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($chart_labels) ?>,
                datasets: [{
                    data: <?= json_encode($chart_counts) ?>,
                    backgroundColor: <?= json_encode($chart_colors) ?>,
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                cutout: '70%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 12,
                            padding: 20,
                            color: getLegendColor()
                        }
                    }
                }
            }
        });

        // Update legend color when theme toggles (no refresh needed)
        new MutationObserver(function() {
            chart.options.plugins.legend.labels.color = getLegendColor();
            chart.update();
        }).observe(document.documentElement, {
            attributes: true,
            attributeFilter: ['data-theme']
        });
    });
</script>

<?php require_once dirname(__DIR__) . '/layout/footer.php'; ?>