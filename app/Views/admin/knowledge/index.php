<div class="toolbar">
    <form class="filters" method="get" action="<?= e(url('/admin/knowledge')) ?>">
        <label class="sr-only" for="q">Search knowledge</label>
        <input id="q" name="q" value="<?= e($search) ?>" placeholder="Search articles and FAQs">
        <button class="button button-ghost" type="submit">Search</button>
    </form>
    <?php if (can('knowledge.manage')): ?>
        <a class="button button-primary" href="<?= e(url('/admin/knowledge/create')) ?>">Add article</a>
    <?php endif; ?>
</div>
<section class="panel">
    <?php if ($articles === []): ?>
        <div class="empty-state"><i class="bi bi-journal"></i><p>No articles match this search.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                <tr><th>Title</th><th>Category</th><th>Type</th><th>Status</th><th>Updated</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php foreach ($articles as $article): ?>
                    <tr>
                        <td><?= e($article['title']) ?></td>
                        <td><?= e($article['category_name']) ?></td>
                        <td><?= e($article['article_type'] === 'faq' ? 'FAQ' : 'Article') ?></td>
                        <td><span class="status-pill <?= (int) $article['is_active'] === 1 ? 'status-resolved' : 'status-closed' ?>"><?= (int) $article['is_active'] === 1 ? 'Active' : 'Inactive' ?></span></td>
                        <td><?= e(format_datetime($article['updated_at'])) ?></td>
                        <td class="row-actions">
                            <?php if (can('knowledge.manage')): ?>
                                <a class="button button-ghost button-small" href="<?= e(url('/admin/knowledge/' . $article['id'] . '/edit')) ?>">Edit</a>
                                <form method="post" action="<?= e(url('/admin/knowledge/' . $article['id'] . '/toggle')) ?>">
                                    <?= csrf_field() ?>
                                    <button class="button button-ghost button-small" type="submit"><?= (int) $article['is_active'] === 1 ? 'Deactivate' : 'Activate' ?></button>
                                </form>
                                <form method="post" action="<?= e(url('/admin/knowledge/' . $article['id'] . '/delete')) ?>" data-confirm="Delete this article? This cannot be undone.">
                                    <?= csrf_field() ?>
                                    <button class="button button-danger button-small" type="submit">Delete</button>
                                </form>
                            <?php else: ?>
                                <span class="muted">View only</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?php require BASE_PATH . '/app/Views/partials/pager.php'; ?>
</section>
