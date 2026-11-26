<?php
$interactive = $interactive ?? false;
$conversationId = (int) ($conversationId ?? 0);
$previousQuestion = '';
$regenerateId = 0;
if ($interactive) {
    for ($index = count($messages) - 1; $index >= 0; $index--) {
        if (($messages[$index]['sender'] ?? '') === 'assistant' && ($messages[$index]['response_mode'] ?? '') !== 'system') {
            $regenerateId = (int) $messages[$index]['id'];
            break;
        }
    }
}
?>
<?php if ($messages === []): ?>
    <div class="empty-state"><p>No messages in this conversation yet.</p></div>
<?php endif; ?>
<?php foreach ($messages as $message): ?>
    <?php
    $isCustomer = $message['sender'] === 'customer';
    if ($isCustomer) {
        $previousQuestion = (string) $message['content'];
    }
    $supportHref = url('/support') . '?' . http_build_query([
        'conversation_id' => $conversationId,
        'question' => mb_substr($previousQuestion, 0, 300),
    ]);
    $feedback = $message['feedback'] ?? null;
    ?>
    <article class="turn <?= $isCustomer ? 'turn-customer' : 'turn-assistant' ?>">
        <div class="turn-main">
            <header class="turn-meta">
                <span><?= $isCustomer ? 'You' : 'Assistant' ?></span>
                <time datetime="<?= e($message['created_at']) ?>"><?= e($message['created_label']) ?></time>
                <?php if (!$isCustomer && $message['response_mode'] === 'development'): ?>
                    <span class="mode-badge">Development test mode</span>
                <?php endif; ?>
                <?php if (!$isCustomer && $message['response_mode'] === 'error'): ?>
                    <span class="mode-badge mode-badge-warn">Not an AI answer</span>
                <?php endif; ?>
            </header>
            <div class="message-body">
                <?php if ($isCustomer): ?>
                    <p><?= nl($message['content']) ?></p>
                <?php else: ?>
                    <?= message_html((string) $message['content']) ?>
                <?php endif; ?>
            </div>
            <span class="copy-source" aria-hidden="true"><?= e($message['content']) ?></span>
            <?php if (!$isCustomer && $message['sources'] !== []): ?>
                <ul class="sources">
                    <?php foreach ($message['sources'] as $source): ?>
                        <li><?= e($source['title']) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <?php if ($interactive && !$isCustomer && $message['suggest_human']): ?>
                <a class="human-link" href="<?= e($supportHref) ?>">Contact support about this</a>
            <?php endif; ?>
            <?php if ($interactive && !$isCustomer): ?>
                <div class="message-actions">
                    <button class="text-button" type="button" data-copy>Copy</button>
                    <?php if ((int) $message['id'] === $regenerateId): ?>
                        <button class="text-button" type="button" data-regenerate>Regenerate</button>
                    <?php endif; ?>
                    <?php if ($message['response_mode'] !== 'system'): ?>
                        <button class="text-button <?= (int) $feedback === 1 ? 'is-selected' : '' ?>" type="button" data-feedback="1" data-message-id="<?= e((string) $message['id']) ?>" aria-pressed="<?= (int) $feedback === 1 ? 'true' : 'false' ?>">Helpful</button>
                        <button class="text-button <?= (int) $feedback === -1 ? 'is-selected' : '' ?>" type="button" data-feedback="-1" data-message-id="<?= e((string) $message['id']) ?>" aria-pressed="<?= (int) $feedback === -1 ? 'true' : 'false' ?>">Not helpful</button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </article>
<?php endforeach; ?>
