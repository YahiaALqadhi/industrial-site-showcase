<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductCatalogController extends Controller
{
    private const RAW_MATERIALS_ROOT_SLUG = 'raw-materials';

    public function index()
    {
        $categories = Category::query()
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return view('front.products.index', compact('categories'));
    }

    public function category(Request $request, string $slug)
    {
        $category = Category::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $breadcrumbs = $this->breadcrumbs($category);

        if ($category->slug === self::RAW_MATERIALS_ROOT_SLUG) {
            return $this->rawMaterialsCategory(
                $request,
                $category,
                $breadcrumbs
            );
        }

        $subcategories = Category::query()
            ->where('parent_id', $category->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $products = Product::query()
            ->where('category_id', $category->id)
            ->where('is_active', true)
            ->latest()
            ->paginate(12);

        return view(
            'front.products.category',
            compact(
                'category',
                'subcategories',
                'products',
                'breadcrumbs'
            )
        );
    }

    public function product(string $slug)
    {
        $product = Product::query()
            ->with([
                'category',
                'images',
                'features',
                'rawMaterialDetail',
            ])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $breadcrumbs = $this->breadcrumbs($product->category);

        $isRawMaterial = collect($breadcrumbs)
            ->contains(
                fn (Category $category) => $category->slug === self::RAW_MATERIALS_ROOT_SLUG
            );

        $relatedProducts = collect();

        if ($isRawMaterial) {
            $relatedProducts = Product::query()
                ->with('rawMaterialDetail')
                ->where('category_id', $product->category_id)
                ->where('is_active', true)
                ->where('id', '!=', $product->id)
                ->orderBy('name')
                ->limit(6)
                ->get();
        }

        return view(
            'front.products.show',
            compact(
                'product',
                'breadcrumbs',
                'isRawMaterial',
                'relatedProducts'
            )
        );
    }

    private function rawMaterialsCategory(
        Request $request,
        Category $category,
        array $breadcrumbs
    ) {
        $subcategories = Category::query()
            ->where('parent_id', $category->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $applicationSlug = trim(
            (string) $request->query('application', '')
        );

        $search = trim(
            (string) $request->query('q', '')
        );

        $selectedApplication = null;

        if ($applicationSlug !== '') {
            $selectedApplication = $subcategories
                ->firstWhere('slug', $applicationSlug);
        }

        $productQuery = Product::query()
            ->with([
                'category',
                'rawMaterialDetail',
            ])
            ->where('is_active', true);

        if ($selectedApplication) {
            $productQuery->where(
                'category_id',
                $selectedApplication->id
            );
        } else {
            $productQuery->whereIn(
                'category_id',
                $subcategories->pluck('id')
            );
        }

        if ($search !== '') {
            $productQuery->where(function ($query) use ($search) {
                $query
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('short_desc', 'like', "%{$search}%")
                    ->orWhereHas(
                        'rawMaterialDetail',
                        function ($detailQuery) use ($search) {
                            $detailQuery
                                ->where(
                                    'item_name',
                                    'like',
                                    "%{$search}%"
                                )
                                ->orWhere(
                                    'chemical_name',
                                    'like',
                                    "%{$search}%"
                                );
                        }
                    );
            });
        }

        $products = $productQuery
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $isRawMaterialsCatalog = true;

        return view(
            'front.products.category',
            compact(
                'category',
                'subcategories',
                'products',
                'breadcrumbs',
                'selectedApplication',
                'search',
                'isRawMaterialsCatalog'
            )
        );
    }

    private function breadcrumbs(Category $category): array
    {
        $trail = [];
        $current = $category;

        $seen = [];
        while ($current && ! isset($seen[$current->id])) {
            $seen[$current->id] = true;
            $trail[] = $current;
            $current = $current->parent;
        }

        return array_reverse($trail);
    }
}
