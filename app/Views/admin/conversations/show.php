<?php $conversationId = (int) $conversation['id']; $interactive = false; ?>
<section class="panel">
    <div class="panel-head">
        <div>
            <h2><?= e($conversation['title'] ?: 'New conversation') ?></h2>
            <p class="muted"><?= e($conversation['customer_name'] ?: 'Guest') ?> · <?= e($conversation['customer_email'] ?: 'No email') ?> · <?= e($conversation['customer_phone'] ?: 'No phone') ?></p>
        </div>
        <a class="button button-ghost button-small" href="<?= e(url('/admin/conversations')) ?>">All conversations</a>
    </div>
    <div class="transcript">
        <?php require BASE_PATH . '/app/Views/partials/messages.php'; ?>
    </div>
</section>
