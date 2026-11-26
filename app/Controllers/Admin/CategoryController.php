<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Validator;
use App\Models\KnowledgeCategory;

final class CategoryController extends Controller
{
    public function index(Request $request): void
    {
        require_ability('knowledge.view');
        $this->render('admin/categories/index', [
            'title' => 'Categories',
            'categories' => KnowledgeCategory::all(),
        ], 'layouts/admin');
    }

    public function create(Request $request): void
    {
        require_ability('knowledge.manage');
        $this->render('admin/categories/form', [
            'title' => 'New category',
            'category' => null,
        ], 'layouts/admin');
    }

    public function store(Request $request): void
    {
        require_ability('knowledge.manage');
        $data = $this->validated($request);
        $id = KnowledgeCategory::create($data['name'], $data['description'], $data['sort_order'], $data['is_active']);
        log_activity('category.create', 'Added category #' . $id . '.');
        set_flash('success', 'Category saved.');
        $this->redirect('/admin/categories');
    }

    public function edit(Request $request): void
    {
        require_ability('knowledge.manage');
        $this->render('admin/categories/form', [
            'title' => 'Edit category',
            'category' => $this->category($request),
        ], 'layouts/admin');
    }

    public function update(Request $request): void
    {
        require_ability('knowledge.manage');
        $category = $this->category($request);
        $data = $this->validated($request);
        KnowledgeCategory::update((int) $category['id'], $data['name'], $data['description'], $data['sort_order'], $data['is_active']);
        log_activity('category.update', 'Updated category #' . $category['id'] . '.');
        set_flash('success', 'Category updated.');
        $this->redirect('/admin/categories');
    }

    public function destroy(Request $request): void
    {
        require_ability('knowledge.manage');
        $category = $this->category($request);
        if (KnowledgeCategory::articleCount((int) $category['id']) > 0) {
            set_flash('error', 'Move or delete the articles in this category before deleting it.');
            $this->redirect('/admin/categories');
        }
        KnowledgeCategory::delete((int) $category['id']);
        log_activity('category.delete', 'Deleted category #' . $category['id'] . '.');
        set_flash('success', 'Category deleted.');
        $this->redirect('/admin/categories');
    }

    private function category(Request $request): array
    {
        $category = KnowledgeCategory::find((int) $request->param('id'));
        if ($category === null) {
            throw new HttpException('Category not found.', 404);
        }

        return $category;
    }

    private function validated(Request $request): array
    {
        $data = [
            'name' => $request->string('name'),
            'description' => $request->string('description'),
            'sort_order' => $request->string('sort_order', '0'),
        ];
        $validator = Validator::make($data, [
            'name' => 'required|min:2|max:120',
            'description' => 'max:500',
            'sort_order' => 'integer',
        ]);
        if ($validator->fails()) {
            $this->failValidation($request, $validator->errors());
        }

        return [
            'name' => $data['name'],
            'description' => $data['description'],
            'sort_order' => (int) $data['sort_order'],
            'is_active' => $request->input('is_active') === '1',
        ];
    }
}
