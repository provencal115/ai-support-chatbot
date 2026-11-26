<main class="auth-screen">
    <section class="auth-card">
        <h1>Access denied</h1>
        <p><?= e($message ?? 'You do not have access to that page.') ?></p>
        <a class="button button-primary" href="<?= e(url('/admin')) ?>">Back to the desk</a>
    </section>
</main>
