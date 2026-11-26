<?php foreach (pull_flashes() as $type => $message): ?>
    <div class="notice notice-<?= e((string) $type) ?>" role="status"><?= e((string) $message) ?></div>
<?php endforeach; ?>
