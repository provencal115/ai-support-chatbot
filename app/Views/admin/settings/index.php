<section class="split">
    <article class="panel">
        <h2>Business profile</h2>
        <p class="muted">These public details appear in the chat and are included in the assistant prompt. If you change the phone or email, also update the contact knowledge article.</p>
        <form class="stack-form" method="post" action="<?= e(url('/admin/settings')) ?>">
            <?= csrf_field() ?>
            <?php
            $fields = [
                'business_name' => 'Business name',
                'assistant_name' => 'Assistant name',
                'support_email' => 'Public email',
                'support_phone' => 'Public phone',
                'business_hours' => 'Hours',
            ];
            ?>
            <?php foreach ($fields as $key => $label): ?>
                <div class="field">
                    <label for="<?= e($key) ?>"><?= e($label) ?></label>
                    <input id="<?= e($key) ?>" name="<?= e($key) ?>" required value="<?= e(old($key, (string) $settings[$key])) ?>">
                    <?php if ($error = field_error($key)): ?><p class="field-error"><?= e($error) ?></p><?php endif; ?>
                </div>
            <?php endforeach; ?>
            <div class="field">
                <label for="welcome_message">Welcome message</label>
                <textarea id="welcome_message" name="welcome_message" required maxlength="500" rows="4"><?= e(old('welcome_message', (string) $settings['welcome_message'])) ?></textarea>
                <?php if ($error = field_error('welcome_message')): ?><p class="field-error"><?= e($error) ?></p><?php endif; ?>
                <p class="muted">New conversations use this message. Existing conversations keep the welcome they already stored.</p>
            </div>
            <button class="button button-primary" type="submit">Save settings</button>
        </form>
    </article>
    <div class="stack">
        <article class="panel">
            <h2>Assistant connection</h2>
            <dl class="detail-list">
                <div><dt>Environment</dt><dd><?= e($environment) ?></dd></div>
                <div><dt>Application URL</dt><dd><?= e($appUrl !== '' ? $appUrl : 'Not set') ?></dd></div>
                <div><dt>OpenAI model</dt><dd><?= e($model !== '' ? $model : 'gpt-4o-mini') ?></dd></div>
                <div><dt>API key</dt><dd><?= $openaiConfigured ? 'Configured in the environment file' : 'Missing' ?></dd></div>
            </dl>
            <?php if (!$openaiConfigured): ?>
                <p class="banner banner-warn">No API key is configured. Local installs use development test mode. Production installs show a configuration message and do not pretend that live AI replies are working.</p>
            <?php endif; ?>
            <p class="muted">The key stays in <code>.env</code> and is never shown here or sent to the browser.</p>
        </article>
        <article class="panel">
            <h2>Change password</h2>
            <form class="stack-form" method="post" action="<?= e(url('/admin/settings/password')) ?>">
                <?= csrf_field() ?>
                <div class="field">
                    <label for="current_password">Current password</label>
                    <input id="current_password" name="current_password" type="password" required autocomplete="current-password">
                    <?php if ($error = field_error('current_password')): ?><p class="field-error"><?= e($error) ?></p><?php endif; ?>
                </div>
                <div class="field">
                    <label for="new_password">New password</label>
                    <input id="new_password" name="new_password" type="password" required minlength="10" autocomplete="new-password">
                    <?php if ($error = field_error('new_password')): ?><p class="field-error"><?= e($error) ?></p><?php endif; ?>
                </div>
                <div class="field">
                    <label for="new_password_confirmation">Confirm new password</label>
                    <input id="new_password_confirmation" name="new_password_confirmation" type="password" required autocomplete="new-password">
                </div>
                <button class="button button-primary" type="submit">Update password</button>
            </form>
        </article>
    </div>
</section>
