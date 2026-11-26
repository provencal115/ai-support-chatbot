<?php
$counts = $analytics['counts'];
$recentConversations = $recentConversations ?? [];
$rate = $counts['resolution_rate'] === null ? '—' : (string) $counts['resolution_rate'] . '%';
?>
<section class="metric-band" aria-label="Primary metrics">
    <div class="metric-lead">
        <p>Conversations</p>
        <strong><?= e((string) $counts['conversations']) ?></strong>
        <span><?= e((string) $counts['open_conversations']) ?> open now</span>
    </div>
    <dl class="metric-row">
        <div><dt>Open conversations</dt><dd><?= e((string) $counts['open_conversations']) ?></dd></div>
        <div><dt>Customer messages</dt><dd><?= e((string) $counts['customer_messages']) ?></dd></div>
        <div><dt>Unanswered questions</dt><dd><?= e((string) $counts['unanswered']) ?></dd></div>
        <div><dt>Support enquiries</dt><dd><?= e((string) $counts['enquiries']) ?></dd></div>
        <div><dt>Resolution rate</dt><dd><?= e($rate) ?></dd></div>
    </dl>
</section>
<p class="metric-footnote">Resolution rate is resolved and closed enquiries divided by all enquiries. Unanswered questions are assistant replies marked unanswered.</p>

<?php require BASE_PATH . '/app/Views/partials/analytics-data.php'; ?>
<section class="insight-layout">
    <article class="panel panel-dominant">
        <div class="panel-head">
            <div>
                <h2>Conversation trend</h2>
                <p class="muted">New conversations over the last 14 days.</p>
            </div>
            <a href="<?= e(url('/admin/analytics')) ?>">Full analytics</a>
        </div>
        <div class="chart-box chart-box-tall"><canvas id="conversationsChart"></canvas></div>
    </article>
    <article class="panel">
        <div class="panel-head">
            <div>
                <h2>Enquiry status</h2>
                <p class="muted">Current support queue.</p>
            </div>
        </div>
        <div class="chart-box"><canvas id="statusChart"></canvas></div>
    </article>
</section>

<section class="report-grid">
    <article class="panel">
        <div class="panel-head"><h2>Recent conversations</h2><a href="<?= e(url('/admin/conversations')) ?>">View all</a></div>
        <?php if ($recentConversations === []): ?>
            <div class="empty-state"><p>No conversations yet.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Conversation</th><th>Customer</th><th>Status</th><th>Updated</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentConversations as $conversation): ?>
                        <tr>
                            <td><a href="<?= e(url('/admin/conversations/' . $conversation['id'])) ?>"><?= e($conversation['title'] ?: 'New conversation') ?></a></td>
                            <td><?= e($conversation['customer_name'] ?: 'Guest') ?></td>
                            <td><span class="status-pill <?= $conversation['status'] === 'open' ? 'status-in_progress' : 'status-closed' ?>"><?= e(ucfirst((string) $conversation['status'])) ?></span></td>
                            <td><?= e(format_datetime($conversation['updated_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </article>
    <article class="panel">
        <div class="panel-head"><h2>Latest enquiries</h2><a href="<?= e(url('/admin/enquiries')) ?>">View all</a></div>
        <?php if ($analytics['recent_enquiries'] === []): ?>
            <div class="empty-state"><p>No enquiries yet.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Name</th><th>Status</th><th>Received</th></tr></thead>
                    <tbody>
                    <?php foreach ($analytics['recent_enquiries'] as $enquiry): ?>
                        <tr>
                            <td><a href="<?= e(url('/admin/enquiries/' . $enquiry['id'])) ?>"><?= e($enquiry['name']) ?></a></td>
                            <td><span class="status-pill status-<?= e($enquiry['status']) ?>"><?= e(enquiry_status_label($enquiry['status'])) ?></span></td>
                            <td><?= e(format_datetime($enquiry['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </article>
    <article class="panel">
        <div class="panel-head"><h2>Recent activity</h2></div>
        <?php if ($activity === []): ?>
            <div class="empty-state"><p>No admin activity yet.</p></div>
        <?php else: ?>
            <ol class="activity-list">
                <?php foreach ($activity as $item): ?>
                    <li>
                        <strong><?= e($item['description']) ?></strong>
                        <span><?= e($item['admin_name'] ?? 'System') ?> · <?= e(format_datetime($item['created_at'])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </article>
    <article class="panel">
        <div class="panel-head"><h2>Knowledge base</h2><a href="<?= e(url('/admin/knowledge')) ?>">Articles</a></div>
        <p class="knowledge-stat"><strong><?= e((string) $counts['articles']) ?></strong> active articles · <?= e((string) $counts['cited_answers']) ?> replies cite a source</p>
        <?php if ($analytics['cited_articles'] === []): ?>
            <div class="empty-state"><p>No article has been cited yet. Citations appear when an answer is stored with its sources.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Cited article</th><th>Uses</th></tr></thead>
                    <tbody>
                    <?php foreach ($analytics['cited_articles'] as $article): ?>
                        <tr>
                            <td><?= e($article['title']) ?></td>
                            <td><?= e((string) $article['total']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </article>
</section>
