<?php

/**
 * @var int $page
 * @var int $totalPages
 * @var string $prefix  (optional — query string prefix like "q=bug&")
 */
if (!isset($totalPages) || $totalPages <= 1) return;

$prefix = $prefix ?? '';

// Smart page list: always show first, last, and ±2 around current
$range = 2;
$shown = [1];
for ($i = max(2, $page - $range); $i <= min($totalPages - 1, $page + $range); $i++) {
    $shown[] = $i;
}
if ($totalPages > 1) $shown[] = $totalPages;
$shown = array_values(array_unique($shown));
sort($shown);
?>

<nav aria-label="Pagination" class="pagination-wrapper">
    <ul class="pagination">
        <!-- Previous -->
        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= $page <= 1 ? '#' : '?' . $prefix . 'page=' . ($page - 1) ?>">
                <i class="bi bi-chevron-left"></i> Prev
            </a>
        </li>

        <?php
        $prev = 0;
        foreach ($shown as $p):
            if ($p - $prev > 1): ?>
                <li class="page-item disabled"><span class="page-link">…</span></li>
            <?php endif; ?>
            <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                <a class="page-link" href="?<?= $prefix ?>page=<?= $p ?>"><?= $p ?></a>
            </li>
        <?php
            $prev = $p;
        endforeach;
        ?>

        <!-- Next -->
        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= $page >= $totalPages ? '#' : '?' . $prefix . 'page=' . ($page + 1) ?>">
                Next <i class="bi bi-chevron-right"></i>
            </a>
        </li>
    </ul>
</nav>