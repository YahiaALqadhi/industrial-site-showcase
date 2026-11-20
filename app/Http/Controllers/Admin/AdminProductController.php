<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductStoreRequest;
use App\Http\Requests\Admin\ProductUpdateRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductFeature;
use App\Models\ProductImage;
use App\Services\MediaTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminProductController extends Controller
{
    private const RAW_MATERIALS_ROOT_SLUG = 'raw-materials';

    public function index(Request $request)
    {
        $this->authorize('viewAny', Product::class);

        $query = Product::query()->with('category');

        $search = trim((string) $request->query('q', ''));

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        $categoryId = $request->query('category_id');

        if (! empty($categoryId)) {
            $query->where('category_id', $categoryId);
        }

        $products = $query
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $categories = Category::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.products.index', compact(
            'products',
            'categories',
            'search',
            'categoryId'
        ));
    }

    public function create()
    {
        $this->authorize('create', Product::class);

        $categories = Category::query()
            ->with('parent')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $rawMaterialCategoryIds = $this->rawMaterialCategoryIds($categories);

        return view('admin.products.create', compact(
            'categories',
            'rawMaterialCategoryIds'
        ));
    }

    public function store(ProductStoreRequest $request)
    {
        $product = $this->saveProduct($request, new Product);

        return redirect()->route('admin.products.edit', $product)->with('success', 'Product created successfully.');
    }

    public function edit(Product $product)
    {
        $this->authorize('update', $product);

        $product->load([
            'images',
            'features',
            'category',
            'rawMaterialDetail',
        ]);

        $categories = Category::query()
            ->with('parent')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $rawMaterialCategoryIds = $this->rawMaterialCategoryIds($categories);

        return view('admin.products.edit', compact(
            'product',
            'categories',
            'rawMaterialCategoryIds'
        ));
    }

    public function update(ProductUpdateRequest $request, Product $product)
    {
        $this->saveProduct($request, $product);

        return redirect()->route('admin.products.edit', $product)->with('success', 'Product updated successfully.');
    }

    private function saveProduct(ProductStoreRequest|ProductUpdateRequest $request, Product $product): Product
    {
        return (new MediaTransaction)->run(function (MediaTransaction $media) use ($request, $product) {
            $data = $request->safe()->only(['category_id', 'name', 'slug', 'short_desc', 'description', 'is_active']);
            Category::query()->whereKey($data['category_id'])->lockForUpdate()->firstOrFail();
            if ($product->exists) {
                $product = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
            }
            if (empty($data['slug'])) {
                $data['slug'] = Str::slug($data['name']);
            }
            foreach (['cover_image' => 'products/covers', 'brochure_pdf' => 'products/brochures'] as $field => $directory) {
                if ($request->hasFile($field)) {
                    $data[$field] = $media->store($request->file($field), $directory);
                    $media->deleteAfterCommit($product->getAttribute($field));
                }
            }
            $data['is_active'] = (bool) ($data['is_active'] ?? false);
            $product->fill($data)->save();
            $product->load('category');

            // Changing a category must not silently erase data for the other product type.
            if (! $this->isRawMaterialCategory($product->category) && $request->has('features')) {
                $this->syncFeatures($product, $request->validated('features') ?? []);
            }
            $this->storeGalleryImages($product, $request, $media);
            $this->deleteGalleryImagesByIds($product, $request->validated('delete_gallery') ?? [], $media);
            if ($request->has('raw_material')) {
                $this->syncRawMaterialDetails($product, $request->validated('raw_material'));
            }

            return $product;
        });
    }

    public function destroy(Product $product)
    {
        $this->authorize('delete', $product);

        (new MediaTransaction)->run(function (MediaTransaction $media) use ($product) {
            $product = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
            $media->deleteAfterCommit($product->cover_image);
            $media->deleteAfterCommit($product->brochure_pdf);
            foreach ($product->images as $image) {
                $media->deleteAfterCommit($image->path);
            }
            $product->delete();
        });

        return redirect()->route('admin.products.index')->with('success', 'Product deleted successfully.');
    }

    public function show(Product $product)
    {
        $this->authorize('view', $product);

        return redirect()
            ->route('admin.products.edit', $product);
    }

    private function storeGalleryImages(
        Product $product,
        Request $request,
        MediaTransaction $media
    ): void {
        if (! $request->hasFile('gallery_images')) {
            return;
        }

        $files = $request->file('gallery_images', []);

        $nextSort = (int) (
            $product->images()->max('sort_order') ?? 0
        );

        foreach ($files as $file) {
            $path = $media->store($file, 'products/gallery');

            $nextSort++;

            ProductImage::query()->create([
                'product_id' => $product->id,
                'path' => $path,
                'sort_order' => $nextSort,
            ]);
        }
    }

    private function deleteGalleryImagesByIds(
        Product $product,
        array $ids,
        MediaTransaction $media
    ): void {
        $ids = array_values(
            array_filter(
                array_map('intval', $ids)
            )
        );

        if (count($ids) === 0) {
            return;
        }

        $images = $product->images()
            ->whereIn('id', $ids)
            ->get();

        foreach ($images as $img) {
            $media->deleteAfterCommit($img->path);
            $img->delete();
        }
    }

    private function syncFeatures(
        Product $product,
        array $features
    ): void {
        $clean = [];

        foreach ($features as $text) {
            $value = trim((string) $text);

            if ($value === '') {
                continue;
            }

            $clean[] = [
                'text' => $value,
                'sort_order' => count($clean),
            ];
        }

        $product->features()->delete();

        foreach ($clean as $row) {
            ProductFeature::query()->create([
                'product_id' => $product->id,
                'text' => $row['text'],
                'sort_order' => $row['sort_order'],
            ]);
        }
    }

    private function syncRawMaterialDetails(
        Product $product,
        ?array $rawMaterialData
    ): void {
        $product->loadMissing('category');

        if (
            ! $product->category ||
            ! $this->isRawMaterialCategory($product->category)
        ) {
            return;
        }

        $data = $this->cleanRawMaterialData(
            $rawMaterialData ?? []
        );

        if (! $this->rawMaterialDataHasContent($data)) {
            $product->rawMaterialDetail()->delete();

            return;
        }

        $product->rawMaterialDetail()->updateOrCreate(
            [],
            $data
        );
    }

    private function cleanRawMaterialData(array $data): array
    {
        $parameters = $this->cleanNameValueRows(
            $data['parameters'] ?? []
        );

        $keyProperties = $this->cleanTextList(
            $data['key_properties'] ?? []
        );

        $applications = $this->cleanTextList(
            $data['applications'] ?? []
        );

        $specifications = $this->cleanSpecifications(
            $data['specifications'] ?? []
        );

        return [
            'item_name' => $this->nullableString(
                $data['item_name'] ?? null
            ),

            'chemical_name' => $this->nullableString(
                $data['chemical_name'] ?? null
            ),

            'molecular_weight' => $this->nullableString(
                $data['molecular_weight'] ?? null
            ),

            'molecular_formula' => $this->nullableString(
                $data['molecular_formula'] ?? null
            ),

            'einecs' => $this->nullableString(
                $data['einecs'] ?? null
            ),

            'parameters' => $parameters ?: null,

            'key_properties' => $keyProperties ?: null,

            'specifications' => $specifications,

            'applications' => $applications ?: null,

            'storage_handling' => $this->nullableString(
                $data['storage_handling'] ?? null
            ),
        ];
    }

    private function cleanNameValueRows(array $rows): array
    {
        $clean = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $name = trim((string) ($row['name'] ?? ''));
            $value = trim((string) ($row['value'] ?? ''));

            if ($name === '' && $value === '') {
                continue;
            }

            $clean[] = [
                'name' => $name,
                'value' => $value,
            ];
        }

        return $clean;
    }

    private function cleanTextList(array $items): array
    {
        $clean = [];

        foreach ($items as $item) {
            $value = trim((string) $item);

            if ($value === '') {
                continue;
            }

            $clean[] = $value;
        }

        return $clean;
    }

    private function cleanSpecifications(array $data): ?array
    {
        $columns = [];

        foreach (($data['columns'] ?? []) as $column) {
            $columns[] = trim((string) $column);
        }

        $rows = [];

        foreach (($data['rows'] ?? []) as $row) {
            if (! is_array($row)) {
                continue;
            }

            $label = trim((string) ($row['label'] ?? ''));

            $values = [];

            foreach (($row['values'] ?? []) as $value) {
                $values[] = trim((string) $value);
            }

            $hasValue = false;

            foreach ($values as $value) {
                if ($value !== '') {
                    $hasValue = true;
                    break;
                }
            }

            if ($label === '' && ! $hasValue) {
                continue;
            }

            $rows[] = [
                'label' => $label,
                'values' => $values,
            ];
        }

        $hasColumn = false;

        foreach ($columns as $column) {
            if ($column !== '') {
                $hasColumn = true;
                break;
            }
        }

        if (! $hasColumn && count($rows) === 0) {
            return null;
        }

        return [
            'columns' => $columns,
            'rows' => $rows,
        ];
    }

    private function rawMaterialDataHasContent(
        array $data
    ): bool {
        $textFields = [
            'item_name',
            'chemical_name',
            'molecular_weight',
            'molecular_formula',
            'einecs',
            'storage_handling',
        ];

        foreach ($textFields as $field) {
            if (! empty($data[$field])) {
                return true;
            }
        }

        $arrayFields = [
            'parameters',
            'key_properties',
            'specifications',
            'applications',
        ];

        foreach ($arrayFields as $field) {
            if (! empty($data[$field])) {
                return true;
            }
        }

        return false;
    }

    private function nullableString(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : $value;
    }

    private function rawMaterialCategoryIds(
        $categories
    ) {
        return $categories
            ->filter(
                fn (Category $category) => $this->isRawMaterialCategory($category)
            )
            ->pluck('id')
            ->values();
    }

    private function isRawMaterialCategory(
        Category $category
    ): bool {
        $current = $category;

        $seen = [];
        while ($current && ! isset($seen[$current->id])) {
            $seen[$current->id] = true;
            if (
                $current->slug ===
                self::RAW_MATERIALS_ROOT_SLUG
            ) {
                return true;
            }

            $current = $current->parent;
        }

        return false;
    }
}
