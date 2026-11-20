<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryStoreRequest;
use App\Http\Requests\Admin\CategoryUpdateRequest;
use App\Models\Category;
use App\Services\MediaTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminCategoryController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Category::class);

        $categories = Category::query()
            ->with('parent')
            ->orderBy('parent_id')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20);

        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        $this->authorize('create', Category::class);

        $parents = Category::query()
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $rawMaterialsRootId = $parents
            ->firstWhere('slug', 'raw-materials')
            ?->id;

        return view(
            'admin.categories.create',
            compact('parents', 'rawMaterialsRootId')
        );
    }

    public function store(CategoryStoreRequest $request)
    {
        (new MediaTransaction)->run(function (MediaTransaction $media) use ($request) {
            $data = $request->safe()->except('image');
            $category = new Category;
            $category->assertValidParent(isset($data['parent_id']) ? (int) $data['parent_id'] : null);
            if (empty($data['slug'])) {
                $data['slug'] = Str::slug($data['name']);
            }
            if ($request->hasFile('image')) {
                $data['image'] = $media->store($request->file('image'), 'categories');
            }
            $data['is_active'] = (bool) ($data['is_active'] ?? false);
            $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
            $category->fill($data)->save();
        });

        return redirect()->route('admin.categories.index')->with('success', 'Category created successfully.');
    }

    public function edit(Category $category)
    {
        $this->authorize('update', $category);

        $parents = Category::query()
            ->whereNull('parent_id')
            ->where('id', '!=', $category->id)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $rawMaterialsRootId = $parents
            ->firstWhere('slug', 'raw-materials')
            ?->id;

        return view(
            'admin.categories.edit',
            compact('category', 'parents', 'rawMaterialsRootId')
        );
    }

    public function update(CategoryUpdateRequest $request, Category $category)
    {
        (new MediaTransaction)->run(function (MediaTransaction $media) use ($request, $category) {
            $data = $request->safe()->except('image');
            $category->assertValidParent(isset($data['parent_id']) ? (int) $data['parent_id'] : null);
            $category->refresh();
            if (empty($data['slug'])) {
                $data['slug'] = Str::slug($data['name']);
            }
            if ($request->hasFile('image')) {
                $data['image'] = $media->store($request->file('image'), 'categories');
                $media->deleteAfterCommit($category->image);
            }
            $data['is_active'] = (bool) ($data['is_active'] ?? false);
            $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
            $category->update($data);
        });

        return redirect()->route('admin.categories.index')->with('success', 'Category updated successfully.');
    }

    public function destroy(Category $category)
    {
        $this->authorize('delete', $category);
        (new MediaTransaction)->run(function (MediaTransaction $media) use ($category) {
            $category = Category::query()->whereKey($category->id)->lockForUpdate()->firstOrFail();
            if ($category->children()->exists() || $category->products()->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'delete' => 'Cannot delete a category that has subcategories or products.',
                ]);
            }
            $media->deleteAfterCommit($category->image);
            $category->delete();
        });

        return redirect()->route('admin.categories.index')->with('success', 'Category deleted successfully.');
    }

    public function show(Category $category)
    {
        $this->authorize('view', $category);

        return redirect()->route('admin.categories.edit', $category);
    }
}
