<?php

/**
 * @var int $page        Current page number (1-indexed)
 * @var int $totalPages  Total number of pages
 */
if (!isset($totalPages) || $totalPages <= 1) return;

$prefix = '';
if (!empty($_GET)) {
    $qs = $_GET;
    unset($qs['page']);
    $qs = array_filter($qs, fn($v) => $v !== '' && $v !== null);
    if (!empty($qs)) $prefix = http_build_query($qs) . '&';
}

$range = 2;
$shown = [1];
for ($i = max(2, $page - $range); $i <= min($totalPages - 1, $page + $range); $i++) $shown[] = $i;
if ($totalPages > 1) $shown[] = $totalPages;
$shown = array_values(array_unique($shown));
sort($shown);
?>
<nav aria-label="Pagination" class="pagination-wrapper">
    <ul class="pagination">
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
        <?php $prev = $p;
        endforeach; ?>
        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= $page >= $totalPages ? '#' : '?' . $prefix . 'page=' . ($page + 1) ?>">
                Next <i class="bi bi-chevron-right"></i>
            </a>
        </li>
    </ul>
</nav>