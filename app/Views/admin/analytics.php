<?php require BASE_PATH . '/app/Views/partials/analytics-data.php'; ?>
<section class="chart-grid chart-grid-wide">
    <article class="panel">
        <div class="panel-head"><h2>Conversations over 14 days</h2></div>
        <div class="chart-box chart-box-tall"><canvas id="conversationsChart"></canvas></div>
    </article>
    <article class="panel">
        <div class="panel-head"><h2>Unanswered questions over 14 days</h2></div>
        <div class="chart-box chart-box-tall"><canvas id="unansweredChart"></canvas></div>
    </article>
    <article class="panel">
        <div class="panel-head"><h2>Most frequently asked questions</h2></div>
        <?php if ($analytics['top_questions'] === []): ?>
            <div class="empty-state"><i class="bi bi-bar-chart"></i><p>No customer questions yet.</p></div>
        <?php else: ?>
            <div class="chart-box chart-box-tall"><canvas id="questionsChart"></canvas></div>
        <?php endif; ?>
    </article>
    <article class="panel">
        <div class="panel-head"><h2>Support enquiry statuses</h2></div>
        <div class="chart-box chart-box-tall"><canvas id="statusChart"></canvas></div>
    </article>
</section>

<section class="split">
    <article class="panel">
        <div class="panel-head"><h2>Question totals</h2></div>
        <?php if ($analytics['top_questions'] === []): ?>
            <div class="empty-state"><p>No questions have been grouped yet.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Question</th><th>Times asked</th></tr></thead>
                    <tbody>
                    <?php foreach ($analytics['top_questions'] as $question): ?>
                        <tr>
                            <td><?= e($question['question']) ?></td>
                            <td><?= e((string) $question['count']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </article>
    <article class="panel">
        <div class="panel-head"><h2>Latest unanswered questions</h2></div>
        <?php if ($analytics['recent_unanswered'] === []): ?>
            <div class="empty-state"><i class="bi bi-check2"></i><p>No unanswered questions.</p></div>
        <?php else: ?>
            <ul class="activity-list">
                <?php foreach ($analytics['recent_unanswered'] as $item): ?>
                    <li>
                        <a href="<?= e(url('/admin/conversations/' . $item['conversation_id'])) ?>"><?= e($item['question']) ?></a>
                        <span><?= e(format_datetime($item['created_at'])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </article>
</section>
