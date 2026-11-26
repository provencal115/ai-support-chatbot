<section class="split">
    <article class="panel">
        <div class="panel-head">
            <h2><?= e($enquiry['name']) ?></h2>
            <span class="status-pill status-<?= e($enquiry['status']) ?>"><?= e(enquiry_status_label($enquiry['status'])) ?></span>
        </div>
        <dl class="detail-list">
            <div><dt>Email</dt><dd><?= e($enquiry['email']) ?></dd></div>
            <div><dt>Phone</dt><dd><?= e($enquiry['phone']) ?></dd></div>
            <div><dt>Received</dt><dd><?= e(format_datetime($enquiry['created_at'])) ?></dd></div>
            <div><dt>Updated</dt><dd><?= e(format_datetime($enquiry['updated_at'])) ?></dd></div>
            <?php if (!empty($enquiry['conversation_id'])): ?>
                <div><dt>Conversation</dt><dd><a href="<?= e(url('/admin/conversations/' . $enquiry['conversation_id'])) ?>"><?= e($enquiry['conversation_title'] ?: 'Open conversation') ?></a></dd></div>
            <?php endif; ?>
        </dl>
        <h3>Enquiry</h3>
        <p class="prose"><?= nl($enquiry['enquiry']) ?></p>
    </article>
    <article class="panel">
        <h2>Update status</h2>
        <p class="muted">Saving a status stores it for the desk. It does not send another email or WhatsApp message.</p>
        <form class="stack-form" method="post" action="<?= e(url('/admin/enquiries/' . $enquiry['id'])) ?>">
            <?= csrf_field() ?>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <?php foreach ($statuses as $item): ?>
                        <option value="<?= e($item) ?>" <?= old('status', (string) $enquiry['status']) === $item ? 'selected' : '' ?>><?= e(enquiry_status_label($item)) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($error = field_error('status')): ?><p class="field-error"><?= e($error) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="admin_notes">Internal notes</label>
                <textarea id="admin_notes" name="admin_notes" rows="6" maxlength="5000"><?= e(old('admin_notes', (string) ($enquiry['admin_notes'] ?? ''))) ?></textarea>
                <?php if ($error = field_error('admin_notes')): ?><p class="field-error"><?= e($error) ?></p><?php endif; ?>
            </div>
            <button class="button button-primary" type="submit">Save enquiry</button>
        </form>
    </article>
</section>
<section class="panel">
    <div class="panel-head">
        <h2>Notifications</h2>
    </div>
    <div class="notify-grid">
        <?php foreach (['email' => 'Email', 'whatsapp' => 'WhatsApp'] as $channel => $label): ?>
            <?php
            $noticeStatus = $enquiry[$channel . '_status'] ?? null;
            $noticeError = trim((string) ($enquiry[$channel . '_error'] ?? ''));
            $noticeSentAt = $enquiry[$channel . '_sent_at'] ?? null;
            ?>
            <article>
                <h3><?= e($label) ?></h3>
                <p><span class="status-pill status-<?= e((string) ($noticeStatus ?? 'recorded')) ?>"><?= e(notification_status_label(is_string($noticeStatus) ? $noticeStatus : null)) ?></span></p>
                <?php if ($noticeStatus === 'sent' && $noticeSentAt): ?>
                    <p class="muted">Accepted <?= e(format_datetime((string) $noticeSentAt)) ?>. A retry will not send this channel again.</p>
                <?php elseif ($noticeError !== ''): ?>
                    <p class="field-error"><?= e($noticeError) ?></p>
                <?php else: ?>
                    <p class="muted">No notification has been recorded for this channel.</p>
                <?php endif; ?>
                <?php if ($noticeStatus !== 'sent' && $noticeStatus !== 'sending'): ?>
                    <form method="post" action="<?= e(url('/admin/enquiries/' . $enquiry['id'] . '/notify')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="channel" value="<?= e($channel) ?>">
                        <button class="button button-ghost" type="submit">Retry <?= e($label) ?></button>
                    </form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
</section>
