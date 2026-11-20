<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\SecurityFixtures;
use Tests\TestCase;

class ProductSecurityTest extends TestCase
{
    use RefreshDatabase, SecurityFixtures;

    public function test_support_cannot_manage_products_categories_or_services(): void
    {
        $product = $this->product();
        $this->actingAs($this->account(User::ROLE_SUPPORT));
        foreach (['products', 'categories', 'services'] as $resource) {
            $this->get('/admin/'.$resource)->assertForbidden();
            $this->get('/admin/'.$resource.'/create')->assertForbidden();
            $this->postJson('/admin/'.$resource, [])->assertForbidden();
        }
        $this->get('/admin/products/'.$product->id)->assertForbidden();
        $this->get('/admin/products/'.$product->id.'/edit')->assertForbidden();
        $this->patchJson('/admin/products/'.$product->id, ['name' => 'Changed'])->assertForbidden();
        $this->deleteJson('/admin/products/'.$product->id)->assertForbidden();
        $this->assertSame('Product', $product->fresh()->name);
    }

    public static function unsafeUploads(): array
    {
        return [['cover_image', 'payload.php', '<?php echo 1;', 'application/x-httpd-php'],
            ['cover_image', 'image.jpg', '<?php echo 1;', 'image/jpeg'],
            ['cover_image', 'image.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>', 'image/svg+xml'],
            ['brochure_pdf', 'payload.pdf', '<?php echo 1;', 'application/pdf']];
    }

    #[DataProvider('unsafeUploads')]
    public function test_executable_and_forged_uploads_are_rejected(string $field, string $name, string $content, string $mime): void
    {
        $category = $this->category();
        $temporaryPath = tempnam(storage_path('app'), 'upload-');
        file_put_contents($temporaryPath, $content);
        // Supply a forged client MIME while letting fileinfo inspect the actual bytes.
        $file = new UploadedFile($temporaryPath, $name, $mime, null, true);
        $this->actingAs($this->account())->postJson('/admin/products', [
            'category_id' => $category->id, 'name' => 'Unsafe upload', $field => $file,
        ])->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertDatabaseCount('products', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_image_content_with_php_extension_is_rejected(): void
    {
        $this->actingAs($this->account())->postJson('/admin/products', [
            'category_id' => $this->category()->id, 'name' => 'Invalid extension',
            'cover_image' => UploadedFile::fake()->image('image.php'),
        ])->assertUnprocessable()->assertJsonValidationErrors('cover_image');
    }

    public function test_oversized_images_are_rejected(): void
    {
        $this->actingAs($this->account())->postJson('/admin/products', [
            'category_id' => $this->category()->id, 'name' => 'Oversized',
            'cover_image' => UploadedFile::fake()->image('large.jpg')->size(6145),
        ])->assertUnprocessable()->assertJsonValidationErrors('cover_image');
    }

    public function test_another_products_gallery_identifiers_cannot_be_deleted(): void
    {
        $target = $this->product();
        $other = $this->product();
        $image = $other->images()->create(['path' => 'products/gallery/other.jpg', 'sort_order' => 0]);
        Storage::disk('public')->put($image->path, 'original');
        $this->actingAs($this->account())->patchJson('/admin/products/'.$target->id, [
            'category_id' => $target->category_id, 'name' => $target->name, 'delete_gallery' => [$image->id],
        ])->assertUnprocessable()->assertJsonValidationErrors('delete_gallery.0');
        $this->assertNotNull($image->fresh());
        Storage::disk('public')->assertExists($image->path);
    }

    public function test_valid_authorized_upload_uses_generated_filename_and_accepts_product_content(): void
    {
        $this->actingAs($this->account())->post('/admin/products', [
            'category_id' => $this->category()->id, 'name' => 'Safe product',
            'description' => 'Chemical formula: H2O < 5%', 'features' => ['Feature'],
            'cover_image' => UploadedFile::fake()->image('customer-original-name.jpg'),
        ])->assertSessionHasNoErrors()->assertRedirect();
        $product = \App\Models\Product::firstOrFail();
        $this->assertStringStartsWith('products/covers/', $product->cover_image);
        $this->assertStringNotContainsString('customer-original-name', $product->cover_image);
        Storage::disk('public')->assertExists($product->cover_image);
        $this->assertSame('Chemical formula: H2O < 5%', $product->description);
        $this->assertSame('Feature', $product->features()->firstOrFail()->text);
    }
}
