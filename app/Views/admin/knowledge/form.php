<?php
$isEdit = $article !== null;
$action = $isEdit ? url('/admin/knowledge/' . $article['id']) : url('/admin/knowledge');
$selectedCategory = (string) old('category_id', (string) ($article['category_id'] ?? ''));
$selectedType = old('article_type', (string) ($article['article_type'] ?? 'article'));
$active = old('is_active', ((int) ($article['is_active'] ?? 1) === 1) ? '1' : '0') === '1';
?>
<section class="panel form-panel">
    <form class="stack-form" method="post" action="<?= e($action) ?>">
        <?= csrf_field() ?>
        <div class="field">
            <label for="title">Title</label>
            <input id="title" name="title" required maxlength="180" value="<?= e(old('title', (string) ($article['title'] ?? ''))) ?>">
            <?php if ($error = field_error('title')): ?><p class="field-error"><?= e($error) ?></p><?php endif; ?>
        </div>
        <div class="form-row">
            <div class="field">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id" required>
                    <option value="">Choose a category</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= e((string) $category['id']) ?>" <?= $selectedCategory === (string) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($error = field_error('category_id')): ?><p class="field-error"><?= e($error) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="article_type">Type</label>
                <select id="article_type" name="article_type">
                    <option value="article" <?= $selectedType === 'article' ? 'selected' : '' ?>>Article</option>
                    <option value="faq" <?= $selectedType === 'faq' ? 'selected' : '' ?>>FAQ</option>
                </select>
            </div>
        </div>
        <div class="field">
            <label for="content">Content</label>
            <textarea id="content" name="content" required rows="12" maxlength="20000"><?= e(old('content', (string) ($article['content'] ?? ''))) ?></textarea>
            <?php if ($error = field_error('content')): ?><p class="field-error"><?= e($error) ?></p><?php endif; ?>
        </div>
        <label class="check-line">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" <?= $active ? 'checked' : '' ?>>
            Active for customer answers
        </label>
        <div class="form-actions">
            <button class="button button-primary" type="submit"><?= $isEdit ? 'Save changes' : 'Create article' ?></button>
            <a class="button button-ghost" href="<?= e(url('/admin/knowledge')) ?>">Cancel</a>
        </div>
    </form>
    <?php if ($isEdit): ?>
        <p class="muted">Created <?= e(format_datetime($article['created_at'])) ?>. Updated <?= e(format_datetime($article['updated_at'])) ?>.</p>
    <?php endif; ?>
</section>
