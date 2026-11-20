<?php

namespace Tests\Feature\Security;

use App\Models\Category;
use App\Models\ProductImage;
use App\Models\Service;
use App\Services\MediaTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\SecurityFixtures;
use Tests\TestCase;

class MediaIntegrityTest extends TestCase
{
    use RefreshDatabase, SecurityFixtures;

    public function test_failed_product_write_rolls_back_records_and_keeps_old_media(): void
    {
        $product = $this->product(['cover_image' => 'products/covers/original.jpg']);
        $product->features()->create(['text' => 'Original feature', 'sort_order' => 0]);
        Storage::disk('public')->put($product->cover_image, 'original');
        Event::listen('eloquent.creating: '.ProductImage::class, function () {
            throw new \RuntimeException('Simulated gallery persistence failure.');
        });
        try {
            $this->actingAs($this->account())->patch('/admin/products/'.$product->id, [
                'category_id' => $product->category_id, 'name' => 'Changed name',
                'features' => ['Changed feature'],
                'cover_image' => UploadedFile::fake()->image('replacement.jpg'),
                'gallery_images' => [UploadedFile::fake()->image('gallery.jpg')],
            ])->assertServerError();
        } finally {
            Event::forget('eloquent.creating: '.ProductImage::class);
        }
        $this->assertSame('Product', $product->fresh()->name);
        $this->assertSame('Original feature', $product->features()->firstOrFail()->text);
        $this->assertDatabaseCount('product_images', 0);
        $this->assertSame(['products/covers/original.jpg'], Storage::disk('public')->allFiles());
    }

    public function test_successful_product_update_deletes_replaced_media_after_commit(): void
    {
        $product = $this->product(['cover_image' => 'products/covers/original.jpg']);
        Storage::disk('public')->put($product->cover_image, 'original');
        $this->actingAs($this->account())->patch('/admin/products/'.$product->id, [
            'category_id' => $product->category_id, 'name' => $product->name,
            'cover_image' => UploadedFile::fake()->image('replacement.jpg'),
        ])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing('products/covers/original.jpg');
        Storage::disk('public')->assertExists($product->fresh()->cover_image);
    }

    public function test_category_write_failure_keeps_old_image_and_removes_new_upload(): void
    {
        $category = $this->category(['image' => 'categories/original.jpg']);
        Storage::disk('public')->put($category->image, 'original');
        Event::listen('eloquent.updating: '.Category::class, function () {
            throw new \RuntimeException('Simulated category persistence failure.');
        });
        try {
            $this->actingAs($this->account())->patch('/admin/categories/'.$category->id, [
                'name' => 'Changed', 'image' => UploadedFile::fake()->image('replacement.jpg'),
            ])->assertServerError();
        } finally {
            Event::forget('eloquent.updating: '.Category::class);
        }
        $this->assertSame('Category', $category->fresh()->name);
        $this->assertSame(['categories/original.jpg'], Storage::disk('public')->allFiles());
    }

    public function test_category_with_products_cannot_be_deleted_and_database_enforces_restrict(): void
    {
        $product = $this->product();
        $category = $product->category;
        $this->actingAs($this->account())->deleteJson('/admin/categories/'.$category->id)->assertUnprocessable();
        $this->assertNotNull($product->fresh());
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('categories')->where('id', $category->id)->delete();
    }

    public function test_category_cycles_are_rejected_without_modifying_the_tree(): void
    {
        $parent = $this->category();
        $child = $this->category(['parent_id' => $parent->id]);
        $grandchild = $this->category(['parent_id' => $child->id]);
        $this->actingAs($this->account())->patchJson('/admin/categories/'.$parent->id, [
            'name' => $parent->name, 'parent_id' => $grandchild->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('parent_id');
        $this->assertNull($parent->fresh()->parent_id);
        $this->assertSame($parent->id, $child->fresh()->parent_id);
    }

    public function test_switching_product_type_preserves_features_and_raw_material_details(): void
    {
        $ordinary = $this->category();
        $raw = $this->category(['slug' => 'raw-materials']);
        $product = $this->product(['category_id' => $ordinary->id]);
        $product->features()->create(['text' => 'Keep this feature', 'sort_order' => 0]);
        $this->actingAs($this->account())->patch('/admin/products/'.$product->id, [
            'category_id' => $raw->id, 'name' => $product->name, 'raw_material' => ['chemical_name' => 'Keep this detail'],
        ])->assertSessionHasNoErrors();
        $this->patch('/admin/products/'.$product->id, [
            'category_id' => $ordinary->id, 'name' => $product->name,
        ])->assertSessionHasNoErrors();
        $this->assertSame('Keep this feature', $product->features()->firstOrFail()->text);
        $this->assertSame('Keep this detail', $product->rawMaterialDetail()->firstOrFail()->chemical_name);
    }

    public function test_service_with_inquiries_cannot_be_deleted_and_empty_service_can_be_deleted(): void
    {
        $service = Service::create(['title' => 'Service', 'slug' => 'service']);
        $this->inquiry(['type' => 'service', 'service_id' => $service->id]);
        $this->actingAs($this->account())->deleteJson('/admin/services/'.$service->id)->assertUnprocessable();
        $this->assertNotNull($service->fresh());
        $empty = Service::create(['title' => 'Empty', 'slug' => 'empty']);
        $this->delete('/admin/services/'.$empty->id)->assertRedirect('/admin/services');
        $this->assertNull($empty->fresh());
    }

    public function test_media_deletion_refuses_paths_outside_managed_directories(): void
    {
        Storage::disk('public')->put('private-file.txt', 'keep');
        (new MediaTransaction)->run(function (MediaTransaction $media) {
            $media->deleteAfterCommit('avatars/../private-file.txt');
            $media->deleteAfterCommit('private-file.txt');
        });
        Storage::disk('public')->assertExists('private-file.txt');
    }

    public function test_failure_after_commit_never_removes_new_media_referenced_by_committed_records(): void
    {
        $product = $this->product();
        Log::shouldReceive('warning')->once()->andThrow(new \RuntimeException('Simulated logger failure after commit.'));
        try {
            (new MediaTransaction)->run(function (MediaTransaction $media) use ($product) {
                $path = $media->store(UploadedFile::fake()->image('replacement.jpg'), 'products/covers');
                $product->update(['cover_image' => $path]);
                $media->deleteAfterCommit('outside-managed-directory.txt');
            });
            $this->fail('The simulated post-commit failure did not occur.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Simulated logger failure after commit.', $exception->getMessage());
        }
        Storage::disk('public')->assertExists($product->fresh()->cover_image);
    }
}
