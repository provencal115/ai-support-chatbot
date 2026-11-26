<main class="auth-screen">
    <section class="auth-card">
        <h1>Page not found</h1>
        <p><?= e($message ?? 'That page is not available.') ?></p>
        <a class="button button-primary" href="<?= e(url('/')) ?>">Back to chat</a>
    </section>
</main>
