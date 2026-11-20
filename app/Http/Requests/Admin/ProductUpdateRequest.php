<?php

namespace App\Http\Requests\Admin;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var \App\Models\Product $product */
        $product = $this->route('product');

        return $this->user()->can('update', $product);
    }

    public function rules(): array
    {
        /** @var \App\Models\Product $product */
        $product = $this->route('product');

        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('products', 'slug')->ignore($product->id),
            ],
            'short_desc' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
            'brochure_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],

            'gallery_images' => ['nullable', 'array', 'max:20'],
            'gallery_images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:6144'],

            'delete_gallery' => ['nullable', 'array', 'max:100'],
            'delete_gallery.*' => ['integer', 'distinct', Rule::exists('product_images', 'id')->where('product_id', $product->id)],

            'features' => ['nullable', 'array', 'max:100'],
            'features.*' => ['nullable', 'string', 'max:255'],

            // Raw material basic details
            'raw_material' => ['nullable', 'array'],
            'raw_material.item_name' => ['nullable', 'string', 'max:255'],
            'raw_material.chemical_name' => ['nullable', 'string', 'max:255'],
            'raw_material.molecular_weight' => ['nullable', 'string', 'max:255'],
            'raw_material.molecular_formula' => ['nullable', 'string', 'max:255'],
            'raw_material.einecs' => ['nullable', 'string', 'max:255'],
            'raw_material.storage_handling' => ['nullable', 'string'],

            // Product parameters
            'raw_material.parameters' => ['nullable', 'array'],
            'raw_material.parameters.*.name' => ['nullable', 'string', 'max:255'],
            'raw_material.parameters.*.value' => ['nullable', 'string', 'max:2000'],

            // Key properties
            'raw_material.key_properties' => ['nullable', 'array'],
            'raw_material.key_properties.*' => ['nullable', 'string', 'max:2000'],

            // Applications
            'raw_material.applications' => ['nullable', 'array'],
            'raw_material.applications.*' => ['nullable', 'string', 'max:2000'],

            // Technical specification table
            'raw_material.specifications' => ['nullable', 'array'],
            'raw_material.specifications.columns' => ['nullable', 'array'],
            'raw_material.specifications.columns.*' => ['nullable', 'string', 'max:255'],

            'raw_material.specifications.rows' => ['nullable', 'array'],
            'raw_material.specifications.rows.*.label' => ['nullable', 'string', 'max:255'],
            'raw_material.specifications.rows.*.values' => ['nullable', 'array'],
            'raw_material.specifications.rows.*.values.*' => ['nullable', 'string', 'max:2000'],

            'is_active' => ['nullable', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
        ]);
    }
}
