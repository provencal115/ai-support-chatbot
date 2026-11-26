<main class="auth-screen">
    <section class="auth-card">
        <div class="brand brand-center">
            <span class="logo-mark" aria-hidden="true">L</span>
            <div>
                <strong>Support desk</strong>
                <small>Administrator sign in</small>
            </div>
        </div>
        <h1>Sign in</h1>
        <?php require BASE_PATH . '/app/Views/partials/flashes.php'; ?>
        <form class="stack-form" method="post" action="<?= e(url('/admin/login')) ?>">
            <?= csrf_field() ?>
            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" required maxlength="190" autocomplete="username" value="<?= e(old('email')) ?>" aria-invalid="<?= field_error('email') ? 'true' : 'false' ?>">
                <?php if ($error = field_error('email')): ?><p class="field-error"><?= e($error) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" required maxlength="200" autocomplete="current-password" aria-invalid="<?= field_error('password') ? 'true' : 'false' ?>">
                <?php if ($error = field_error('password')): ?><p class="field-error"><?= e($error) ?></p><?php endif; ?>
            </div>
            <button class="button button-primary" type="submit">Sign in</button>
        </form>
        <?php if (is_local()): ?>
            <aside class="demo-note">
                <strong>Local demo account</strong>
                <p>Email <code>admin@example.com</code></p>
                <p>Password <code>DemoAdmin!2026</code></p>
                <p>This notice is hidden when APP_ENV is not local. Change the password before any public deployment.</p>
            </aside>
        <?php endif; ?>
        <p class="auth-foot"><a href="<?= e(url('/')) ?>">Return to the customer chat</a></p>
    </section>
    <button class="icon-button auth-theme" type="button" data-theme-toggle aria-label="Switch colour theme">
        <i class="bi bi-circle-half"></i>
    </button>
</main>
