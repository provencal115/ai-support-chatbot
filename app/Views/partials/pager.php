<?php if (($pager['pages'] ?? 1) > 1): ?>
    <nav class="pager" aria-label="Pagination">
        <?php if ($pager['page'] > 1): ?>
            <a class="button button-ghost button-small" href="<?= e(page_url($pager['page'] - 1)) ?>">Previous</a>
        <?php endif; ?>
        <span>Page <?= e((string) $pager['page']) ?> of <?= e((string) $pager['pages']) ?></span>
        <?php if ($pager['page'] < $pager['pages']): ?>
            <a class="button button-ghost button-small" href="<?= e(page_url($pager['page'] + 1)) ?>">Next</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
