<?php

namespace Tests\Feature;

use App\Cms\BlogSectionTypes;
use App\Models\BlogAuthor;
use App\Models\BlogCategory;
use App\Models\BlogComment;
use App\Models\BlogPost;
use App\Models\Country;
use App\Models\User;
use Database\Seeders\BlogDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BlogTest extends TestCase
{
    use RefreshDatabase;

    protected function admin(): User
    {
        Role::firstOrCreate(['name' => 'admin']);
        $admin = User::factory()->create(['google_auth_metadata' => ['token' => 'x', 'google_uid' => 'x']]);
        $admin->assignRole('admin');

        return $admin;
    }

    protected function country(string $slug = 'en-in'): Country
    {
        return Country::where('slug', $slug)->firstOrFail();
    }

    protected function makePost(array $attributes = []): BlogPost
    {
        return BlogPost::create($attributes + [
            'country_id' => $this->country()->id,
            'title' => 'Hello world',
            'slug' => 'hello-world',
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);
    }

    protected function settings(BlogPost $post, array $changes = []): array
    {
        return $changes + [
            'title' => $post->title,
            'slug' => $post->slug,
            'status' => $post->status,
            'published_at' => optional($post->published_at)->format('Y-m-d\TH:i'),
            'show_toc' => '1',
            'allow_comments' => '1',
        ];
    }

    public function test_every_section_type_has_a_public_template_and_renders_empty()
    {
        $post = $this->makePost();
        foreach (BlogSectionTypes::keys() as $i => $type) {
            $this->assertTrue(view()->exists('blog.sections.' . $type), "Missing template for $type");
            $post->sections()->create(['type' => $type, 'content' => BlogSectionTypes::clean($type, []), 'sort_order' => $i]);
        }

        $this->get('/en-in/blog/hello-world')->assertOk();
    }

    public function test_demo_article_renders_with_toc_schema_and_continuous_numbering()
    {
        $this->seed(BlogDemoSeeder::class);
        $this->seed(BlogDemoSeeder::class);
        $this->assertSame(1, BlogPost::count());

        $post = BlogPost::first();
        $this->get('/en-in/blog/' . $post->slug)->assertNotFound(); // draft
        $post->update(['status' => 'published', 'published_at' => now()->subHour()]);

        $response = $this->get('/en-in/blog/' . $post->slug)->assertOk()
            ->assertSee('<title>What to Ask a Career Astrologer (12 Example Questions)</title>', false)
            ->assertSee('<em>Questions That Get You Real Answers</em>', false)
            ->assertSee('href="#12-career-questions-you-can-ask-an-astrologer"', false)
            ->assertSee('id="12-career-questions-you-can-ask-an-astrologer"', false)
            ->assertSee('<ol start="10">', false)
            ->assertSee('cms-header', false);

        preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $response->getContent(), $m);
        $graph = collect(json_decode($m[1], true)['@graph'])->keyBy('@type');
        $this->assertSame($post->title, $graph['BlogPosting']['headline']);
        $this->assertCount(7, $graph['FAQPage']['mainEntity']);
        $this->assertSame('Career Astrology', $graph['BreadcrumbList']['itemListElement'][2]['name']);
    }

    public function test_headings_typed_in_the_editor_join_the_table_of_contents()
    {
        $post = $this->makePost();
        $post->sections()->create(['type' => 'rich_text', 'content' => ['body' => '<h2>First part</h2><p>a</p><h2>First part</h2>']]);

        $this->get('/en-in/blog/hello-world')->assertOk()
            ->assertSee('<h2 id="first-part">', false)
            ->assertSee('<h2 id="first-part-2">', false)
            ->assertSee('href="#first-part-2"', false);
    }

    public function test_hidden_sections_are_not_rendered_and_json_ld_cannot_be_broken_out_of()
    {
        $post = $this->makePost(['title' => 'Bad </script><b>title']);
        $post->sections()->create(['type' => 'html', 'content' => ['html' => 'SECRET-BLOCK'], 'is_visible' => false]);

        $this->get('/en-in/blog/hello-world')->assertOk()
            ->assertDontSee('SECRET-BLOCK')
            ->assertDontSee('Bad </script>', false);
    }

    public function test_drafts_and_scheduled_posts_are_hidden_until_due_but_admins_can_preview()
    {
        $this->makePost(['slug' => 'draft', 'title' => 'Draft one', 'status' => 'draft', 'published_at' => null]);
        $this->makePost(['slug' => 'later', 'title' => 'Later one', 'published_at' => now()->addDay()]);

        $this->get('/en-in/blog/draft')->assertNotFound();
        $this->get('/en-in/blog/later')->assertNotFound();
        $this->get('/en-in/blog/draft?preview=1')->assertNotFound(); // guests cannot preview
        $this->get('/en-in/blog')->assertOk()->assertDontSee('Draft one')->assertDontSee('Later one');
        $this->get('/sitemap-blog.xml')->assertOk()->assertDontSee('/blog/later');

        $this->actingAs($this->admin())->get('/en-in/blog/draft?preview=1')->assertOk()->assertSee('noindex', false);
        auth()->logout();

        $this->travel(2)->days();
        $this->get('/en-in/blog/later')->assertOk();
    }

    public function test_posts_belong_to_one_country()
    {
        $this->makePost();

        $this->get('/en-us/blog/hello-world')->assertNotFound();
        $this->get('/en-us/blog')->assertOk()->assertDontSee('Hello world');
    }

    public function test_listing_category_tag_author_search_and_feed()
    {
        $category = BlogCategory::create(['country_id' => $this->country()->id, 'name' => 'Career', 'slug' => 'career']);
        $author = BlogAuthor::create(['name' => 'Asha', 'slug' => 'asha']);
        $post = $this->makePost(['blog_category_id' => $category->id, 'blog_author_id' => $author->id]);
        $post->syncTagNames('Jobs, jobs, करियर');
        $this->makePost(['slug' => 'other', 'title' => 'Unrelated piece']);

        $this->assertCount(2, $post->tags()->get());

        foreach (['/en-in/blog/category/career', '/en-in/blog/tag/jobs', '/en-in/blog/author/asha', '/en-in/blog?q=Hello'] as $url) {
            $this->get($url)->assertOk()->assertSee('Hello world')->assertDontSee('Unrelated piece');
        }
        $this->get('/en-in/blog/category/nope')->assertNotFound();
        $this->get('/en-in/blog/feed.xml')->assertOk()
            ->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8')->assertSee('Hello world');
        $this->assertNotFalse(simplexml_load_string($this->get('/en-in/blog/feed.xml')->getContent()));
        $this->assertNotFalse(simplexml_load_string($this->get('/sitemap-blog.xml')->getContent()));
    }

    public function test_site_menu_links_to_the_blog_only_when_the_country_has_live_posts()
    {
        $link = 'href="' . route('blog.index', 'en-in') . '">Blog</a>';

        $this->get('/en-in/blog')->assertOk()->assertDontSee($link, false);

        $this->makePost(['status' => 'draft', 'published_at' => null]);
        $this->get('/en-in/blog')->assertDontSee($link, false);

        $this->makePost(['slug' => 'live-one', 'title' => 'Live one']);
        $this->get('/en-in/blog')->assertOk()->assertSee($link, false);
    }

    public function test_admin_can_create_a_post_add_save_and_reorder_sections()
    {
        $this->actingAs($this->admin());

        $this->post('/admin/blog/posts', ['country_id' => $this->country()->id, 'title' => 'My First Post'])->assertRedirect();
        $post = BlogPost::firstOrFail();
        $this->assertSame('my-first-post', $post->slug);
        $this->assertSame('draft', $post->status);

        $this->post("/admin/blog/posts/{$post->id}/sections", ['type' => 'rich_text'])->assertRedirect();
        $this->post("/admin/blog/posts/{$post->id}/sections", ['type' => 'faq'])->assertRedirect();
        [$text, $faq] = $post->sections()->get()->all();

        $this->putJson("/admin/blog/sections/{$faq->id}", ['is_visible' => '1', 'content' => [
            'heading' => 'Questions',
            'items' => ['n2' => ['question' => 'B?', 'answer' => 'b'], 'n1' => ['question' => 'A?', 'answer' => 'a'], 'n3' => ['question' => '', 'answer' => '']],
            'unknown' => 'dropped',
        ]])->assertOk()->assertJson(['ok' => true, 'visible' => true]);
        $this->assertSame(['B?', 'A?'], array_column($faq->fresh()->content['items'], 'question'));
        $this->assertArrayNotHasKey('unknown', $faq->fresh()->content);

        $this->postJson("/admin/blog/posts/{$post->id}/sections/reorder", ['order' => [$faq->id, $text->id]])->assertOk();
        $this->assertSame([$faq->id, $text->id], $post->sections()->pluck('id')->all());

        // Admin screens render with sections present.
        $this->get("/admin/blog/posts/{$post->id}/edit")->assertOk()->assertSee('data-ajax', false);
        $this->get('/admin/blog/posts')->assertOk()->assertSee('My First Post');
        $this->get('/admin/blog/posts/create')->assertOk();
        $this->get('/admin/blog/taxonomy')->assertOk();
        $this->get('/admin/blog/authors')->assertOk();
        $this->get('/admin/blog/comments')->assertOk();

        $this->put("/admin/blog/posts/{$post->id}", $this->settings($post, ['status' => 'published', 'published_at' => '', 'tags' => 'One, Two']))->assertRedirect();
        $this->assertTrue($post->fresh()->isLive());
        $this->assertCount(2, $post->tags()->get());
    }

    public function test_changing_a_live_slug_redirects_and_edits_record_the_update_date()
    {
        $post = $this->makePost(['published_at' => now()->subDays(10)]);
        $this->actingAs($this->admin());

        // Settings-only change: not a content update.
        $this->put("/admin/blog/posts/{$post->id}", $this->settings($post, ['meta_title' => 'SEO']))->assertSessionHasNoErrors();
        $this->assertNull($post->fresh()->content_updated_at);

        $this->put("/admin/blog/posts/{$post->id}", $this->settings($post, ['title' => 'Hello again', 'slug' => 'hello-again']))->assertSessionHasNoErrors();
        $this->assertNotNull($post->fresh()->content_updated_at);

        auth()->logout();
        $this->get('/en-in/blog/hello-world')->assertStatus(301)->assertRedirect(url('/en-in/blog/hello-again'));
        $this->get('/en-in/blog/hello-again')->assertOk()->assertSee('Updated');
    }

    public function test_duplicate_copies_sections_tags_and_category_to_another_country_as_draft()
    {
        $category = BlogCategory::create(['country_id' => $this->country()->id, 'name' => 'Career', 'slug' => 'career']);
        $post = $this->makePost(['blog_category_id' => $category->id]);
        $post->syncTagNames('Jobs');
        $post->sections()->create(['type' => 'callout', 'content' => ['text' => 'Tip']]);
        $us = $this->country('en-us');

        $this->actingAs($this->admin())->post("/admin/blog/posts/{$post->id}/duplicate", ['country_id' => $us->id])->assertRedirect();

        $copy = BlogPost::where('country_id', $us->id)->firstOrFail();
        $this->assertSame('draft', $copy->status);
        $this->assertSame($us->id, $copy->category->country_id);
        $this->assertSame($us->id, $copy->tags()->first()->country_id);
        $this->assertSame(1, $copy->sections()->count());
    }

    public function test_comments_are_moderated_escaped_and_spam_protected()
    {
        $this->makePost();
        $url = '/en-in/blog/hello-world/comments';

        $this->post($url, ['name' => 'Ravi', 'email' => 'ravi@example.com', 'body' => '<script>alert(1)</script> nice'])
            ->assertRedirect(url('/en-in/blog/hello-world') . '#comments');
        $comment = BlogComment::firstOrFail();
        $this->assertSame('pending', $comment->status);
        $this->get('/en-in/blog/hello-world')->assertDontSee('Ravi');

        // Honeypot: pretends success, saves nothing.
        $this->post($url, ['name' => 'Bot', 'email' => 'b@example.com', 'body' => 'hello', 'website' => 'x'])->assertSessionHas('comment_success');
        $this->assertSame(1, BlogComment::count());

        $this->post($url, ['name' => 'Spam', 'email' => 's@example.com', 'body' => 'http://a.com http://b.com http://c.com']);
        $this->assertSame('spam', BlogComment::where('name', 'Spam')->value('status'));

        $this->post($url, ['name' => '', 'email' => 'nope', 'body' => ''])->assertSessionHasErrors(['name', 'email', 'body']);

        $this->actingAs($this->admin())
            ->post("/admin/blog/comments/{$comment->id}/reply", ['body' => 'Thank you'])->assertRedirect();
        auth()->logout();

        $this->get('/en-in/blog/hello-world')->assertOk()
            ->assertSee('Ravi')->assertSee('Thank you')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('ravi@example.com');
    }

    public function test_comments_can_be_turned_off()
    {
        $this->makePost(['allow_comments' => false]);

        $this->post('/en-in/blog/hello-world/comments', ['name' => 'a', 'email' => 'a@example.com', 'body' => 'hello'])->assertNotFound();
        $this->get('/en-in/blog/hello-world')->assertOk()->assertDontSee('Leave a comment');
    }

    public function test_blog_is_a_reserved_page_slug()
    {
        $this->actingAs($this->admin())
            ->post('/admin/pages', ['country_id' => $this->country()->id, 'title' => 'Blog', 'slug' => 'blog', 'status' => 'published'])
            ->assertSessionHasErrors('slug');
    }
}
