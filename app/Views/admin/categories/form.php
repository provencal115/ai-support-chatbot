<?php
$isEdit = $category !== null;
$action = $isEdit ? url('/admin/categories/' . $category['id']) : url('/admin/categories');
$active = old('is_active', ((int) ($category['is_active'] ?? 1) === 1) ? '1' : '0') === '1';
?>
<section class="panel form-panel">
    <form class="stack-form" method="post" action="<?= e($action) ?>">
        <?= csrf_field() ?>
        <div class="field">
            <label for="name">Name</label>
            <input id="name" name="name" required maxlength="120" value="<?= e(old('name', (string) ($category['name'] ?? ''))) ?>">
            <?php if ($error = field_error('name')): ?><p class="field-error"><?= e($error) ?></p><?php endif; ?>
        </div>
        <div class="field">
            <label for="description">Description</label>
            <textarea id="description" name="description" maxlength="500" rows="3"><?= e(old('description', (string) ($category['description'] ?? ''))) ?></textarea>
            <?php if ($error = field_error('description')): ?><p class="field-error"><?= e($error) ?></p><?php endif; ?>
        </div>
        <div class="field">
            <label for="sort_order">Sort order</label>
            <input id="sort_order" name="sort_order" inputmode="numeric" value="<?= e(old('sort_order', (string) ($category['sort_order'] ?? '0'))) ?>">
            <?php if ($error = field_error('sort_order')): ?><p class="field-error"><?= e($error) ?></p><?php endif; ?>
        </div>
        <label class="check-line">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" <?= $active ? 'checked' : '' ?>>
            Active
        </label>
        <div class="form-actions">
            <button class="button button-primary" type="submit"><?= $isEdit ? 'Save category' : 'Create category' ?></button>
            <a class="button button-ghost" href="<?= e(url('/admin/categories')) ?>">Cancel</a>
        </div>
    </form>
    <?php if ($isEdit): ?>
        <p class="muted">Created <?= e(format_datetime($category['created_at'])) ?>. Updated <?= e(format_datetime($category['updated_at'])) ?>.</p>
    <?php endif; ?>
</section>
