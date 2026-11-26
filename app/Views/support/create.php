<?php $settings = $settings ?? []; ?>
<main class="support-page" id="main">
    <section class="support-card">
        <a class="back-link" href="<?= e(url('/')) ?>">Back to chat</a>
        <h1>Contact support</h1>
        <p class="lede">Send your details to the support desk. The enquiry is saved for review. Email and WhatsApp alerts are sent to the desk when those channels are configured.</p>
        <?php require BASE_PATH . '/app/Views/partials/flashes.php'; ?>
        <form class="stack-form" method="post" action="<?= e(url('/support')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="conversation_id" value="<?= e((string) ($conversationId ?? 0)) ?>">
            <div class="field">
                <label for="name">Name</label>
                <input id="name" name="name" required maxlength="120" autocomplete="name" value="<?= e(old('name', (string) ($customer['name'] ?? ''))) ?>" aria-invalid="<?= field_error('name') ? 'true' : 'false' ?>">
                <?php if ($error = field_error('name')): ?><p class="field-error"><?= e($error) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" required maxlength="190" autocomplete="email" value="<?= e(old('email', (string) ($customer['email'] ?? ''))) ?>" aria-invalid="<?= field_error('email') ? 'true' : 'false' ?>">
                <?php if ($error = field_error('email')): ?><p class="field-error"><?= e($error) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="phone">Phone</label>
                <input id="phone" name="phone" type="tel" required maxlength="40" autocomplete="tel" value="<?= e(old('phone', (string) ($customer['phone'] ?? ''))) ?>" aria-invalid="<?= field_error('phone') ? 'true' : 'false' ?>">
                <?php if ($error = field_error('phone')): ?><p class="field-error"><?= e($error) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="enquiry">Enquiry</label>
                <textarea id="enquiry" name="enquiry" required minlength="10" maxlength="5000" rows="6"><?= e(old('enquiry', (string) ($prefill ?? ''))) ?></textarea>
                <?php if ($error = field_error('enquiry')): ?><p class="field-error"><?= e($error) ?></p><?php endif; ?>
            </div>
            <button class="button button-primary" type="submit">Submit enquiry</button>
        </form>
    </section>
    <aside class="support-aside">
        <h2>Contact</h2>
        <?php
        $contactEmail = (string) config('notifications.admin_email');
        $contactWhatsapp = (string) config('notifications.whatsapp_display');
        $contactNumber = preg_replace('/\D+/', '', (string) config('notifications.whatsapp_number')) ?? '';
        ?>
        <p><a href="mailto:<?= e($contactEmail) ?>"><?= e($contactEmail) ?></a></p>
        <?php if ($contactNumber !== ''): ?>
            <p><a href="https://wa.me/<?= e($contactNumber) ?>"><?= e($contactWhatsapp) ?></a></p>
        <?php endif; ?>
        <p><?= e($settings['business_hours'] ?? '') ?></p>
    </aside>
</main>
