<main class="auth-screen">
    <section class="auth-card">
        <h1>Session expired</h1>
        <p><?= e($message ?? 'Refresh the page and try again.') ?></p>
        <a class="button button-primary" href="<?= e(url('/')) ?>">Continue</a>
    </section>
</main>
