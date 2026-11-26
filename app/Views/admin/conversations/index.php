<form class="filters" method="get" action="<?= e(url('/admin/conversations')) ?>">
    <label class="sr-only" for="q">Search conversations</label>
    <input id="q" name="q" value="<?= e($search) ?>" placeholder="Search by title, name, or email">
    <button class="button button-ghost" type="submit">Search</button>
</form>
<section class="panel">
    <?php if ($conversations === []): ?>
        <div class="empty-state"><i class="bi bi-chat-left"></i><p>No conversations yet.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Conversation</th><th>Customer</th><th>Messages</th><th>Status</th><th>Updated</th></tr></thead>
                <tbody>
                <?php foreach ($conversations as $conversation): ?>
                    <tr>
                        <td><a href="<?= e(url('/admin/conversations/' . $conversation['id'])) ?>"><?= e($conversation['title'] ?: 'New conversation') ?></a></td>
                        <td><?= e($conversation['customer_name'] ?: 'Guest') ?><div class="muted"><?= e($conversation['customer_email'] ?? '') ?></div></td>
                        <td><?= e((string) $conversation['message_count']) ?></td>
                        <td><span class="status-pill <?= $conversation['status'] === 'open' ? 'status-in_progress' : 'status-closed' ?>"><?= e(ucfirst($conversation['status'])) ?></span></td>
                        <td><?= e(format_datetime($conversation['updated_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?php require BASE_PATH . '/app/Views/partials/pager.php'; ?>
</section>
