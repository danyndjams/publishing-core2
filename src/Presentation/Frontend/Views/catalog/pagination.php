<?php
// src/Presentation/Frontend/Views/catalog/pagination.php

if (!isset($data) || !isset($data['total_pages']) || !isset($data['page'])) {
    return;
}

$totalPages = $data['total_pages'];
$currentPage = $data['page'];
$perPage = $data['per_page'];

if ($totalPages <= 1) {
    return;
}
?>

<div class="rapha-pagination">
    <div class="pagination-links">
        <?php if ($currentPage > 1): ?>
            <a href="?page=<?php echo esc_attr($currentPage - 1); ?>" class="prev">
                ← Précédent
            </a>
        <?php endif; ?>

        <?php
        $start = max(1, $currentPage - 2);
        $end = min($totalPages, $currentPage + 2);
        
        if ($start > 1): ?>
            <a href="?page=1" class="page-link">1</a>
            <?php if ($start > 2): ?>
                <span class="page-dots">…</span>
            <?php endif; ?>
        <?php endif; ?>

        <?php for ($i = $start; $i <= $end; $i++): ?>
            <a href="?page=<?php echo esc_attr($i); ?>" 
               class="page-link <?php echo $i === $currentPage ? 'current' : ''; ?>">
                <?php echo esc_html($i); ?>
            </a>
        <?php endfor; ?>

        <?php if ($end < $totalPages): ?>
            <?php if ($end < $totalPages - 1): ?>
                <span class="page-dots">…</span>
            <?php endif; ?>
            <a href="?page=<?php echo esc_attr($totalPages); ?>" class="page-link">
                <?php echo esc_html($totalPages); ?>
            </a>
        <?php endif; ?>

        <?php if ($currentPage < $totalPages): ?>
            <a href="?page=<?php echo esc_attr($currentPage + 1); ?>" class="next">
                Suivant →
            </a>
        <?php endif; ?>
    </div>
</div>