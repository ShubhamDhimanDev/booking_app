<?php

namespace Tests\Feature;

use App\Cms\Import\ImageImporter;
use App\Models\BlogAuthor;
use App\Models\BlogComment;
use App\Models\BlogPost;
use App\Models\Country;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BlogImportTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');

        Role::firstOrCreate(['name' => 'admin']);
        $admin = User::factory()->create(['google_auth_metadata' => ['token' => 'x', 'google_uid' => 'x']]);
        $admin->assignRole('admin');
        $this->actingAs($admin);
    }

    private function country(): Country
    {
        return Country::where('slug', 'en-in')->firstOrFail();
    }

    /** Uploads the fixture and returns the token of the review page. */
    private function upload(?string $xml = null): string
    {
        $xml ??= file_get_contents(base_path('tests/Fixtures/wordpress-export.xml'));
        $response = $this->post(route('admin.blog.import.upload'), [
            'country_id' => $this->country()->id,
            'file' => UploadedFile::fake()->createWithContent('export.xml', $xml),
        ]);
        $response->assertRedirect();
        preg_match('~/import/([a-f0-9]{32})~', $response->headers->get('Location'), $m);

        return $m[1];
    }

    private function runImport(string $token, array $overrides = [])
    {
        return $this->post(route('admin.blog.import.store', $token), $overrides + [
            'country_id' => $this->country()->id,
            'ids' => [10, 11],
            'status' => 'keep',
            'author' => 'match',
            'comments' => 'approved',
            'existing' => 'skip',
        ]);
    }

    public function test_upload_rejects_files_that_are_not_wordpress_exports()
    {
        $this->post(route('admin.blog.import.upload'), [
            'country_id' => $this->country()->id,
            'file' => UploadedFile::fake()->createWithContent('feed.xml', '<rss><channel><title>x</title></channel></rss>'),
        ])->assertSessionHasErrors('file');

        $this->post(route('admin.blog.import.upload'), [
            'country_id' => $this->country()->id,
            'file' => UploadedFile::fake()->createWithContent('export.xml', '<rss><channel><item>'),
        ])->assertSessionHasErrors('file');

        $this->post(route('admin.blog.import.upload'), [
            'country_id' => $this->country()->id,
            'file' => UploadedFile::fake()->createWithContent('export.csv', 'a,b'),
        ])->assertSessionHasErrors('file');

        $this->assertSame([], Storage::disk('local')->files('blog-imports'));
        $this->assertSame(0, BlogPost::count());
    }

    public function test_review_page_lists_posts_and_what_is_left_out()
    {
        $token = $this->upload();

        $this->get(route('admin.blog.import.preview', ['token' => $token, 'country_id' => $this->country()->id]))
            ->assertOk()
            ->assertSee('Found')
            ->assertSee('Reading a chart &amp; more', false)
            ->assertSee('/en-in/blog/second-post')
            ->assertSee('1 page')
            ->assertSee('1 trashed post');

        $this->assertSame(0, BlogPost::count(), 'nothing is imported before the review is confirmed');
    }

    public function test_import_creates_posts_with_sections_seo_taxonomy_and_comments()
    {
        $token = $this->upload();
        $this->runImport($token, ['images' => '0', 'lead_image' => '1'])->assertRedirect(route('admin.blog.import.result'));

        $this->assertSame(2, BlogPost::count());
        $post = BlogPost::where('slug', 'reading-a-chart')->firstOrFail();

        $this->assertSame('Reading a chart & more', $post->title);
        $this->assertSame('published', $post->status);
        $this->assertSame('2026-03-01 10:00:00', $post->published_at->format('Y-m-d H:i:s')); // 04:30 UTC in Asia/Kolkata
        $this->assertSame('Reading a chart | Old Site', $post->meta_title);
        $this->assertSame('Learn & decide.', $post->meta_description);
        $this->assertSame('Learn & decide.', $post->excerpt);
        $this->assertSame('Astrology', $post->category->name);
        $this->assertSame($this->country()->id, $post->category->country_id);
        $this->assertEqualsCanonicalizing(['Career', 'Love Marriage'], $post->tags->pluck('name')->all());
        $this->assertSame('Asha Rao', $post->author->name);
        $this->assertTrue($post->isLive());

        // Lead image becomes the featured image and leaves the text.
        $this->assertSame('https://old-site.test/wp-content/uploads/2026/01/lead.png', $post->feature_image);
        $this->assertSame('Lead picture', $post->feature_image_alt);

        $sections = $post->sections;
        $this->assertSame(['rich_text', 'cta', 'rich_text', 'video', 'rich_text', 'image', 'rich_text'], $sections->pluck('type')->all());
        $this->assertSame(range(0, 6), $sections->pluck('sort_order')->all());
        $this->assertSame('First idea', $sections[2]->content['heading']);
        $this->assertSame('Second idea', $sections[4]->content['heading']);
        $this->assertSame('Book a session', $sections[1]->content['buttons'][0]['label']);
        $this->assertSame('A caption', $sections[5]->content['caption']);
        $this->assertStringContainsString('శుభోదయం', $sections[6]->content['body']);

        $body = $sections[2]->content['body'];
        $this->assertStringContainsString('<p style="text-align: center">Centered text', $body);
        $this->assertStringNotContainsString('<script', $body);
        $this->assertStringNotContainsString('javascript:', $body);
        $this->assertStringNotContainsString('onclick', $body);

        // The link to the other imported post points at its new address, fragment kept.
        $this->assertStringContainsString('href="/en-in/blog/second-post#faq"', $sections[0]->content['body']);

        // Only the approved real comments: not pending, spam or pingback. Reply threads and staff are kept.
        $this->assertSame(2, $post->comments()->count());
        $reply = BlogComment::where('name', 'Asha Rao')->first();
        $this->assertTrue($reply->is_staff);
        $this->assertSame('approved', $reply->status);
        $this->assertSame(BlogComment::where('name', 'Ravi')->value('id'), $reply->parent_id);
        $this->assertSame('Very helpful & clear.', BlogComment::where('name', 'Ravi')->value('body'));

        // The draft: featured image from the attachment, SEO templates dropped, noindex, never public.
        $draft = BlogPost::where('slug', 'second-post')->firstOrFail();
        $this->assertSame('draft', $draft->status);
        $this->assertNull($draft->published_at);
        $this->assertSame('https://old-site.test/wp-content/uploads/2026/01/featured.png', $draft->feature_image);
        $this->assertNull($draft->meta_title);
        $this->assertTrue($draft->noindex);
        $this->assertSame('A hand-written excerpt.', $draft->excerpt);
        $this->assertSame(1, BlogAuthor::count(), 'the same WordPress author is added once');

        $this->get('/en-in/blog/reading-a-chart')->assertOk();
        $this->get('/en-in/blog/second-post')->assertNotFound();
    }

    public function test_result_page_reports_what_happened()
    {
        $token = $this->upload();

        $this->followingRedirects()->runImport($token, ['images' => '0'])
            ->assertOk()
            ->assertSee('Import finished')
            ->assertSee('Reading a chart');

        $this->assertSame([], Storage::disk('local')->files('blog-imports'), 'the uploaded file is deleted afterwards');
        $this->get(route('admin.blog.import.result'))->assertRedirect(route('admin.blog.import.create'));
    }

    public function test_options_control_status_author_and_comments()
    {
        $other = BlogAuthor::create(['name' => 'Someone Else', 'slug' => 'someone-else']);

        $this->runImport($this->upload(), ['status' => 'draft', 'author' => (string) $other->id, 'comments' => 'all', 'images' => '0']);

        $post = BlogPost::where('slug', 'reading-a-chart')->firstOrFail();
        $this->assertSame('draft', $post->status);
        $this->assertNotNull($post->published_at, 'the original date is kept for when it is published');
        $this->assertSame($other->id, $post->blog_author_id);
        $this->assertSame(3, $post->comments()->count());
        $this->assertSame('pending', BlogComment::where('name', 'Maya')->value('status'));
        $this->assertSame(0, BlogComment::where('name', 'Bot')->count());

        $this->runImport($this->upload(), ['ids' => [10], 'author' => 'none', 'comments' => 'none', 'existing' => 'update', 'images' => '0']);
        $post->refresh();
        $this->assertNull($post->blog_author_id);
        $this->assertSame(3, $post->comments()->count(), 'existing comments are not touched or duplicated');
    }

    public function test_running_the_same_import_twice_does_not_duplicate_and_update_replaces_sections()
    {
        $this->runImport($this->upload(), ['images' => '0', 'lead_image' => '1']);
        $this->runImport($this->upload(), ['images' => '0', 'lead_image' => '1'])->assertRedirect();

        $this->assertSame(2, BlogPost::count());
        $this->assertSame(2, BlogComment::count());

        $post = BlogPost::where('slug', 'reading-a-chart')->firstOrFail();
        $post->sections()->first()->update(['content' => ['heading' => '', 'nav_label' => '', 'body' => '<p>edited</p>']]);
        $post->update(['title' => 'Edited here']);

        $this->runImport($this->upload(), ['ids' => [10], 'existing' => 'skip', 'images' => '0']);
        $this->assertSame('Edited here', $post->fresh()->title);

        $this->runImport($this->upload(), ['ids' => [10], 'existing' => 'update', 'images' => '0', 'lead_image' => '1']);
        $post->refresh();
        $this->assertSame('Reading a chart & more', $post->title);
        $this->assertSame(7, $post->sections()->count());
        $this->assertSame('published', $post->status);
        $this->assertSame(2, BlogComment::count());
    }

    public function test_only_ticked_posts_are_imported()
    {
        $this->runImport($this->upload(), ['ids' => [11], 'images' => '0']);

        $this->assertSame(['second-post'], BlogPost::pluck('slug')->all());
        // Links to a post that was not imported are left as they were.
        $this->runImport($this->upload(), ['ids' => [10], 'images' => '0']);
        $this->assertStringContainsString('href="/en-in/blog/second-post#faq"', BlogPost::where('slug', 'reading-a-chart')->first()->sections()->first()->content['body']);
    }

    public function test_nothing_selected_is_an_error()
    {
        $token = $this->upload();

        $this->runImport($token, ['ids' => []])->assertSessionHasErrors('ids');
        $this->assertSame(0, BlogPost::count());
    }

    public function test_images_from_the_old_site_are_copied_into_the_media_library()
    {
        // No DNS in tests: treat every host as public.
        $this->app->bind(ImageImporter::class, fn () => new class extends ImageImporter {
            protected function hostIsPublic(string $host): bool
            {
                return true;
            }
        });
        Http::fake([
            'old-site.test/*' => Http::response(base64_decode(self::PNG), 200, ['Content-Type' => 'image/png']),
            '*' => Http::response('nope', 500),
        ]);

        $this->runImport($this->upload(), ['ids' => [10], 'images' => '1', 'lead_image' => '1']);

        $post = BlogPost::where('slug', 'reading-a-chart')->firstOrFail();
        $media = Media::all();

        // lead.png and inside.png; the picture on elsewhere.test is never requested.
        $this->assertSame(['inside.png', 'lead.png'], $media->pluck('original_name')->sort()->values()->all());
        $this->assertSame($media->firstWhere('original_name', 'lead.png')->url, $post->feature_image);
        $this->assertSame($media->firstWhere('original_name', 'inside.png')->url, $post->sections->firstWhere('type', 'image')->content['image']);
        $this->assertStringContainsString('https://elsewhere.test/pic.png', $post->sections->last()->content['body']);
        Storage::disk('public')->assertExists($media->first()->path);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'elsewhere.test'));

        // Importing again reuses the files.
        $this->runImport($this->upload(), ['ids' => [10], 'images' => '1', 'lead_image' => '1', 'existing' => 'update']);
        $this->assertSame(2, Media::count());
    }

    public function test_an_image_that_cannot_be_copied_keeps_its_old_address_and_is_reported()
    {
        $this->app->bind(ImageImporter::class, fn () => new class extends ImageImporter {
            protected function hostIsPublic(string $host): bool
            {
                return true;
            }
        });
        Http::fake(['*' => Http::response('gone', 404)]);

        $token = $this->upload();
        $this->followingRedirects()->runImport($token, ['ids' => [10], 'images' => '1', 'lead_image' => '1'])
            ->assertOk()
            ->assertSee('could not be copied')
            ->assertSee('HTTP 404');

        $this->assertSame(0, Media::count());
        $this->assertSame('https://old-site.test/wp-content/uploads/2026/01/lead.png', BlogPost::first()->feature_image);
    }

    public function test_private_network_addresses_are_never_fetched()
    {
        Http::fake();
        $xml = str_replace('old-site.test', '127.0.0.1', file_get_contents(base_path('tests/Fixtures/wordpress-export.xml')));

        $token = $this->upload($xml);
        $this->followingRedirects()->runImport($token, ['ids' => [10], 'images' => '1', 'lead_image' => '1'])->assertOk();

        Http::assertNothingSent();
        $this->assertStringContainsString('http', BlogPost::first()->feature_image);
    }

    public function test_the_import_screens_are_reachable_from_the_posts_list()
    {
        $this->get(route('admin.blog.posts.index'))->assertSee(route('admin.blog.import.create'), false);
        $this->get(route('admin.blog.import.create'))->assertOk()->assertSee('WordPress export file');
    }
}
