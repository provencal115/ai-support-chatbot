<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Validator;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeCategory;

final class KnowledgeController extends Controller
{
    public function index(Request $request): void
    {
        require_ability('knowledge.view');
        $search = $request->string('q');
        $pager = paginate(KnowledgeArticle::adminCount($search), (int) $request->string('page', '1'));
        $this->render('admin/knowledge/index', [
            'title' => 'Knowledge base',
            'articles' => KnowledgeArticle::adminList($search, $pager['per_page'], $pager['offset']),
            'search' => $search,
            'pager' => $pager,
        ], 'layouts/admin');
    }

    public function create(Request $request): void
    {
        require_ability('knowledge.manage');
        $this->render('admin/knowledge/form', [
            'title' => 'New article',
            'article' => null,
            'categories' => KnowledgeCategory::options(),
        ], 'layouts/admin');
    }

    public function store(Request $request): void
    {
        require_ability('knowledge.manage');
        $data = $this->validated($request);
        $id = KnowledgeArticle::create($data['category_id'], $data['title'], $data['content'], $data['article_type'], $data['is_active']);
        log_activity('knowledge.create', 'Added knowledge article #' . $id . '.');
        set_flash('success', 'Article saved.');
        $this->redirect('/admin/knowledge');
    }

    public function edit(Request $request): void
    {
        require_ability('knowledge.manage');
        $article = $this->article($request);
        $this->render('admin/knowledge/form', [
            'title' => 'Edit article',
            'article' => $article,
            'categories' => KnowledgeCategory::all(),
        ], 'layouts/admin');
    }

    public function update(Request $request): void
    {
        require_ability('knowledge.manage');
        $article = $this->article($request);
        $data = $this->validated($request);
        KnowledgeArticle::update((int) $article['id'], $data['category_id'], $data['title'], $data['content'], $data['article_type'], $data['is_active']);
        log_activity('knowledge.update', 'Updated knowledge article #' . $article['id'] . '.');
        set_flash('success', 'Article updated.');
        $this->redirect('/admin/knowledge');
    }

    public function toggle(Request $request): void
    {
        require_ability('knowledge.manage');
        $article = $this->article($request);
        KnowledgeArticle::toggle((int) $article['id']);
        log_activity('knowledge.toggle', 'Changed active state for article #' . $article['id'] . '.');
        set_flash('success', 'Article status updated.');
        $this->redirect('/admin/knowledge');
    }

    public function destroy(Request $request): void
    {
        require_ability('knowledge.manage');
        $article = $this->article($request);
        KnowledgeArticle::delete((int) $article['id']);
        log_activity('knowledge.delete', 'Deleted knowledge article #' . $article['id'] . '.');
        set_flash('success', 'Article deleted.');
        $this->redirect('/admin/knowledge');
    }

    private function article(Request $request): array
    {
        $article = KnowledgeArticle::find((int) $request->param('id'));
        if ($article === null) {
            throw new HttpException('Article not found.', 404);
        }

        return $article;
    }

    private function validated(Request $request): array
    {
        $data = [
            'title' => $request->string('title'),
            'category_id' => $request->string('category_id'),
            'article_type' => $request->string('article_type'),
            'content' => $request->string('content'),
        ];
        $validator = Validator::make($data, [
            'title' => 'required|min:3|max:180',
            'category_id' => 'required|integer',
            'article_type' => 'required|in:article,faq',
            'content' => 'required|min:10|max:20000',
        ]);
        if ($validator->fails()) {
            $this->failValidation($request, $validator->errors());
        }

        $category = KnowledgeCategory::find((int) $data['category_id']);
        if ($category === null) {
            $this->failValidation($request, ['category_id' => 'Choose a category.']);
        }

        return [
            'title' => $data['title'],
            'category_id' => (int) $data['category_id'],
            'article_type' => $data['article_type'],
            'content' => $data['content'],
            'is_active' => $request->input('is_active') === '1',
        ];
    }
}
