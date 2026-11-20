<?php

namespace Tests\Concerns;

use App\Models\Category;
use App\Models\Inquiry;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Str;

trait SecurityFixtures
{
    protected function account(string $role = User::ROLE_ADMIN, array $attributes = []): User
    {
        return User::factory()->create(array_merge(['role' => $role, 'is_active' => true], $attributes));
    }

    protected function category(array $attributes = []): Category
    {
        return Category::create(array_merge(['name' => 'Category', 'slug' => 'category-'.Str::uuid()], $attributes));
    }

    protected function product(array $attributes = []): Product
    {
        return Product::create(array_merge([
            'category_id' => $this->category()->id, 'name' => 'Product', 'slug' => 'product-'.Str::uuid(), 'is_active' => true,
        ], $attributes));
    }

    protected function inquiry(array $attributes = []): Inquiry
    {
        return Inquiry::create(array_merge([
            'type' => Inquiry::TYPE_GENERAL, 'name' => 'Visitor', 'email' => 'visitor@example.test',
            'message' => 'Test inquiry message', 'status' => Inquiry::STATUS_NEW,
        ], $attributes));
    }
}
