<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductVideoTest extends TestCase
{
    use RefreshDatabase;

    protected function admin(): User
    {
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        Role::findOrCreate('admin');
        $u = User::factory()->create();
        $u->assignRole('admin');

        return $u;
    }

    public function test_admin_uploads_keeps_and_removes_videos()
    {
        Storage::fake('public');
        $u = $this->admin();
        $p = Product::create(['name' => 'X', 'slug' => 'x']);

        $this->actingAs($u)->put(route('admin.products.update', $p), [
            'name' => 'X', 'is_active' => 1,
            'new_videos' => [UploadedFile::fake()->create('demo.mp4', 2000, 'video/mp4')],
        ])->assertSessionHasNoErrors();

        $videos = $p->fresh()->videos;
        $this->assertCount(1, $videos);
        $path = 'products/videos/' . basename($videos[0]);
        Storage::disk('public')->assertExists($path);

        // Saving again with "keep" ticked leaves the video alone.
        $this->actingAs($u)->put(route('admin.products.update', $p), [
            'name' => 'X', 'is_active' => 1, 'keep_videos' => $videos,
        ])->assertSessionHasNoErrors();
        $this->assertSame($videos, $p->fresh()->videos);
        Storage::disk('public')->assertExists($path);

        // Un-ticking it removes the record and the file.
        $this->actingAs($u)->put(route('admin.products.update', $p), ['name' => 'X', 'is_active' => 1])->assertSessionHasNoErrors();
        $this->assertSame([], $p->fresh()->videos);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_rejects_non_video_files()
    {
        Storage::fake('public');
        $u = $this->admin();
        $p = Product::create(['name' => 'X', 'slug' => 'x']);

        $this->actingAs($u)->put(route('admin.products.update', $p), [
            'name' => 'X', 'new_videos' => [UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')],
        ])->assertSessionHasErrors('new_videos.0');
    }

    public function test_video_size_limit_is_200_mb()
    {
        Storage::fake('public');
        $u = $this->admin();
        $p = Product::create(['name' => 'X', 'slug' => 'x']);

        // 150 MB is fine...
        $this->actingAs($u)->put(route('admin.products.update', $p), [
            'name' => 'X', 'new_videos' => [UploadedFile::fake()->create('big.mp4', 150 * 1024, 'video/mp4')],
        ])->assertSessionHasNoErrors();
        $this->assertCount(1, $p->fresh()->videos);

        // ...201 MB is not.
        $this->actingAs($u)->put(route('admin.products.update', $p), [
            'name' => 'X', 'keep_videos' => $p->fresh()->videos,
            'new_videos' => [UploadedFile::fake()->create('huge.mp4', 201 * 1024, 'video/mp4')],
        ])->assertSessionHasErrors('new_videos.0');
    }

    public function test_product_page_lists_videos()
    {
        $country = Country::where('slug', 'en-in')->firstOrFail(); // seeded by the CMS migration
        $country->update(['ecommerce_enabled' => true]);
        $p = Product::create(['name' => 'Yantra', 'slug' => 'yantra', 'is_active' => true, 'videos' => ['/storage/products/videos/a.mp4']]);
        $p->prices()->create(['country_id' => $country->id, 'currency' => 'INR', 'mrp' => 100, 'sale_price' => 100]);

        $this->get(route('store.show', [$country->slug, $p->slug]))
            ->assertOk()
            ->assertSee('id="yp-video"', false)
            ->assertSee('data-type="video"', false)
            ->assertSee('/storage/products/videos/a.mp4', false);
    }
}
