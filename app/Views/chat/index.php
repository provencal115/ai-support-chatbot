<?php
$settings = $settings ?? [];
$state = $state ?? ['conversation_id' => 0, 'messages' => [], 'conversations' => [], 'mode' => 'development'];
$messages = $state['messages'];
$conversationId = (int) $state['conversation_id'];
$interactive = true;
$onlyWelcome = count($messages) === 1
    && ($messages[0]['sender'] ?? '') === 'assistant'
    && ($messages[0]['response_mode'] ?? '') === 'system';
$activeTitle = 'New conversation';
foreach ($state['conversations'] as $item) {
    if ((int) $item['id'] === $conversationId) {
        $activeTitle = (string) $item['title'];
    }
}
$business = (string) ($settings['business_name'] ?? 'Support');
$assistant = (string) ($settings['assistant_name'] ?? 'AI Support Assistant');
$welcome = (string) ($settings['welcome_message'] ?? 'Hello. How can I help today?');
$promptIcons = ['bi-grid', 'bi-tag', 'bi-telephone', 'bi-truck', 'bi-calendar-event'];
$statusCopy = match ($state['mode']) {
    'development' => 'Development test mode. Answers come from the knowledge base. OpenAI is not called.',
    'unconfigured' => 'The assistant is not configured. Add an OpenAI API key. This installation will not invent live AI replies.',
    'live' => 'Live assistant. Replies are checked against the knowledge base.',
    default => '',
};
?>
<div
    class="chat-app<?= $onlyWelcome ? ' is-welcome' : '' ?>"
    id="chatApp"
    data-conversation-id="<?= e((string) $conversationId) ?>"
    data-mode="<?= e((string) $state['mode']) ?>"
    data-support-url="<?= e(url('/support')) ?>"
    data-send-url="<?= e(url('/chat/message')) ?>"
    data-new-url="<?= e(url('/chat/conversations')) ?>"
    data-clear-url="<?= e(url('/chat/clear')) ?>"
    data-switch-url="<?= e(url('/chat/switch')) ?>"
    data-regenerate-url="<?= e(url('/chat/regenerate')) ?>"
    data-feedback-url="<?= e(url('/chat/feedback')) ?>"
    data-business-name="<?= e($business) ?>"
    data-assistant-name="<?= e($assistant) ?>"
    data-welcome="<?= e($welcome) ?>"
    data-suggestions="<?= e(json_encode(array_values($suggestions), JSON_UNESCAPED_UNICODE)) ?>"
>
    <aside class="history-panel" id="historyPanel">
        <div class="history-brand">
            <span class="sigil" aria-hidden="true"></span>
            <div>
                <strong><?= e($business) ?></strong>
                <small><?= e($assistant) ?></small>
            </div>
        </div>
        <form method="post" action="<?= e(url('/chat/conversations')) ?>">
            <?= csrf_field() ?>
            <button class="button button-primary history-new" type="submit">New conversation</button>
        </form>
        <label class="history-search">
            <span class="sr-only">Search conversations</span>
            <input id="historySearch" type="search" placeholder="Search conversations" autocomplete="off">
        </label>
        <div class="history-list" id="conversationList">
            <?php if ($state['conversations'] === []): ?>
                <p class="history-empty">Your conversations will appear here.</p>
            <?php endif; ?>
            <?php foreach ($state['conversations'] as $item): ?>
                <button class="history-item <?= (int) $item['id'] === $conversationId ? 'is-current' : '' ?>" type="button" data-switch="<?= e((string) $item['id']) ?>">
                    <span><?= e($item['title']) ?></span>
                    <small><?= e($item['updated_label']) ?></small>
                </button>
            <?php endforeach; ?>
        </div>
        <p class="history-empty" id="historyEmpty" hidden>No conversations match that search.</p>
        <a class="history-foot" href="<?= e(url('/support')) ?>">Contact support</a>
    </aside>
    <div class="scrim" data-history-close hidden></div>
    <main class="chat-main">
        <header class="chat-top">
            <button class="icon-button" type="button" data-history-open aria-label="Open conversation history"><i class="bi bi-layout-sidebar"></i></button>
            <button class="icon-button" type="button" data-sidebar-collapse aria-label="Collapse conversation history" aria-pressed="false"><i class="bi bi-layout-sidebar-inset"></i></button>
            <div class="chat-heading">
                <strong id="conversationTitle"><?= e($activeTitle) ?></strong>
                <p class="status-note" id="assistantStatus"><?= e($statusCopy) ?></p>
            </div>
            <div class="top-actions">
                <button class="icon-button" type="button" data-theme-toggle aria-label="Switch colour theme" aria-pressed="false"><i class="bi bi-circle-half"></i></button>
                <a class="button button-ghost button-small" href="<?= e(url('/support')) ?>">Support</a>
                <form method="post" action="<?= e(url('/chat/conversations')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <button class="button button-ghost button-small" type="submit">New</button>
                </form>
                <button class="button button-ghost button-small" type="button" data-bs-toggle="modal" data-bs-target="#clearModal">Clear</button>
            </div>
        </header>

        <?php require BASE_PATH . '/app/Views/partials/flashes.php'; ?>
        <div id="chatAlert" class="notice notice-error" role="alert" hidden></div>

        <div class="chat-log" id="chat-log" role="log" aria-live="polite" aria-relevant="additions" aria-busy="false">
            <?php if ($onlyWelcome): ?>
                <section class="welcome">
                    <div class="product-lockup">
                        <span class="sigil" aria-hidden="true"></span>
                        <span><?= e($business) ?></span>
                    </div>
                    <h2><?= e($welcome) ?></h2>
                    <p><?= e($assistant) ?> answers from the published knowledge base. It will not invent prices, policies, or contact details.</p>
                    <div class="prompt-grid">
                        <?php foreach ($suggestions as $index => $suggestion): ?>
                            <button class="prompt-card" type="button" data-question="<?= e($suggestion) ?>">
                                <i class="bi <?= e($promptIcons[$index] ?? 'bi-chat') ?>" aria-hidden="true"></i>
                                <span><?= e($suggestion) ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php else: ?>
                <?php require BASE_PATH . '/app/Views/partials/messages.php'; ?>
            <?php endif; ?>
        </div>
        <div id="typing" class="turn turn-assistant" hidden>
            <div class="turn-main typing-line" role="status">
                <span class="dot"></span><span class="dot"></span><span class="dot"></span>
                <span class="sr-only">The assistant is preparing a reply</span>
            </div>
        </div>

        <section class="composer">
            <div class="suggestions" aria-label="Suggested questions">
                <?php foreach ($suggestions as $suggestion): ?>
                    <button class="suggestion" type="button" data-question="<?= e($suggestion) ?>"><?= e($suggestion) ?></button>
                <?php endforeach; ?>
            </div>
            <form id="chatForm" class="composer-form" method="post" action="<?= e(url('/chat/message')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="conversation_id" value="<?= e((string) $conversationId) ?>">
                <label class="sr-only" for="message">Message</label>
                <textarea id="message" name="message" rows="1" maxlength="2000" required placeholder="Ask about services, pricing, delivery, or bookings"></textarea>
                <button class="send-button" id="sendBtn" type="submit" aria-label="Send message"><i class="bi bi-arrow-up" aria-hidden="true"></i></button>
            </form>
            <p class="composer-note">Enter to send. Shift+Enter for a new line.</p>
        </section>
    </main>
</div>

<div class="modal fade" id="clearModal" tabindex="-1" aria-labelledby="clearTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post" action="<?= e(url('/chat/clear')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="conversation_id" value="<?= e((string) $conversationId) ?>">
                <div class="modal-header">
                    <h2 class="modal-title" id="clearTitle">Clear this conversation?</h2>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>This removes the messages in the current conversation and shows the welcome again. Older conversations stay in the list.</p>
                </div>
                <div class="modal-footer">
                    <button class="button button-ghost" type="button" data-bs-dismiss="modal">Keep messages</button>
                    <button class="button button-danger" type="submit">Clear conversation</button>
                </div>
            </form>
        </div>
    </div>
</div>
