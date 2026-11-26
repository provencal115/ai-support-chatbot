<div class="toolbar">
    <p class="muted">Categories group the knowledge the assistant is allowed to use.</p>
    <?php if (can('knowledge.manage')): ?>
        <a class="button button-primary" href="<?= e(url('/admin/categories/create')) ?>">Add category</a>
    <?php endif; ?>
</div>
<section class="panel">
    <?php if ($categories === []): ?>
        <div class="empty-state"><i class="bi bi-tags"></i><p>No categories yet.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Name</th><th>Articles</th><th>Order</th><th>Status</th><th>Updated</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($categories as $category): ?>
                    <tr>
                        <td>
                            <strong><?= e($category['name']) ?></strong>
                            <div class="muted"><?= e($category['description'] ?? '') ?></div>
                        </td>
                        <td><?= e((string) $category['article_count']) ?></td>
                        <td><?= e((string) $category['sort_order']) ?></td>
                        <td><span class="status-pill <?= (int) $category['is_active'] === 1 ? 'status-resolved' : 'status-closed' ?>"><?= (int) $category['is_active'] === 1 ? 'Active' : 'Inactive' ?></span></td>
                        <td><?= e(format_datetime($category['updated_at'])) ?></td>
                        <td class="row-actions">
                            <?php if (can('knowledge.manage')): ?>
                                <a class="button button-ghost button-small" href="<?= e(url('/admin/categories/' . $category['id'] . '/edit')) ?>">Edit</a>
                                <form method="post" action="<?= e(url('/admin/categories/' . $category['id'] . '/delete')) ?>" data-confirm="Delete this category? This only works when it has no articles.">
                                    <?= csrf_field() ?>
                                    <button class="button button-danger button-small" type="submit">Delete</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
