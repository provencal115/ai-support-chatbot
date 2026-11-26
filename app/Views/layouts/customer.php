<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <?php require BASE_PATH . '/app/Views/partials/head.php'; ?>
</head>
<body class="page-customer">
<a class="skip-link" href="#chat-log">Skip to conversation</a>
<?= $content ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if (in_array(request_path(), ['/', '/chat'], true)): ?>
    <script src="<?= e(asset('js/chat.js')) ?>"></script>
<?php endif; ?>
</body>
</html>
