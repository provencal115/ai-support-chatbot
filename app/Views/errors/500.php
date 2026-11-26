<main class="auth-screen">
    <section class="auth-card">
        <h1>Something went wrong</h1>
        <p><?= e($message ?? 'Please try again.') ?></p>
        <a class="button button-primary" href="<?= e(url('/')) ?>">Back to chat</a>
    </section>
</main>
