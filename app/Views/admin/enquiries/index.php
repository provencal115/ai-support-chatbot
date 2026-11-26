<form class="filters" method="get" action="<?= e(url('/admin/enquiries')) ?>">
    <label class="sr-only" for="q">Search enquiries</label>
    <input id="q" name="q" value="<?= e($search) ?>" placeholder="Search name, email, or enquiry">
    <label class="sr-only" for="status">Status</label>
    <select id="status" name="status">
        <option value="">All statuses</option>
        <?php foreach ($statuses as $item): ?>
            <option value="<?= e($item) ?>" <?= $status === $item ? 'selected' : '' ?>><?= e(enquiry_status_label($item)) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="button button-ghost" type="submit">Filter</button>
</form>
<section class="panel">
    <?php if ($enquiries === []): ?>
        <div class="empty-state"><i class="bi bi-inbox"></i><p>No enquiries match this filter.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Customer</th><th>Enquiry</th><th>Status</th><th>Email</th><th>WhatsApp</th><th>Received</th></tr></thead>
                <tbody>
                <?php foreach ($enquiries as $enquiry): ?>
                    <tr>
                        <td><a href="<?= e(url('/admin/enquiries/' . $enquiry['id'])) ?>"><?= e($enquiry['name']) ?></a><div class="muted"><?= e($enquiry['email']) ?></div></td>
                        <td class="clamp"><?= e($enquiry['enquiry']) ?></td>
                        <td><span class="status-pill status-<?= e($enquiry['status']) ?>"><?= e(enquiry_status_label($enquiry['status'])) ?></span></td>
                        <td><span class="status-pill status-<?= e((string) ($enquiry['email_status'] ?? 'recorded')) ?>"><?= e(notification_status_label($enquiry['email_status'] ?? null)) ?></span></td>
                        <td><span class="status-pill status-<?= e((string) ($enquiry['whatsapp_status'] ?? 'recorded')) ?>"><?= e(notification_status_label($enquiry['whatsapp_status'] ?? null)) ?></span></td>
                        <td><?= e(format_datetime($enquiry['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?php require BASE_PATH . '/app/Views/partials/pager.php'; ?>
</section>
