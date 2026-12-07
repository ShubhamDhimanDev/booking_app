<?php

namespace App\Http\Controllers\Admin;

use App\Cms\BlogSectionTypes;
use App\Http\Controllers\Controller;
use App\Models\BlogAuthor;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogRedirect;
use App\Models\BlogTag;
use App\Models\Country;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BlogPostController extends Controller
{
    /** Fields whose change counts as a real content update. */
    private const CONTENT_FIELDS = ['title', 'title_highlight', 'eyebrow', 'lead', 'excerpt', 'feature_image', 'feature_image_alt', 'cta_label', 'cta_url'];

    public function index(Request $request)
    {
        $countries = Country::orderBy('sort_order')->orderBy('name')->get();
        $countryId = $request->query('country_id') ?: optional($countries->firstWhere('is_default', true) ?? $countries->first())->id;
        $state = in_array($request->query('state'), ['draft', 'scheduled', 'published'], true) ? $request->query('state') : '';
        $term = trim((string) $request->query('q'));

        $posts = BlogPost::with(['country', 'category', 'author'])
            ->withCount(['sections', 'comments as pending_count' => fn ($q) => $q->where('status', 'pending')])
            ->where('country_id', $countryId)
            ->when($term !== '', fn ($q) => $q->where('title', 'like', '%' . $term . '%'))
            ->when($state === 'draft', fn ($q) => $q->where('status', 'draft'))
            ->when($state === 'published', fn ($q) => $q->live())
            ->when($state === 'scheduled', fn ($q) => $q->where('status', 'published')->where('published_at', '>', now()))
            ->orderByRaw("case when status = 'draft' then 0 else 1 end")
            ->orderByDesc('published_at')->orderByDesc('updated_at')
            ->paginate(20)->withQueryString();

        return view('admin.blog.posts.index', compact('countries', 'countryId', 'posts', 'state', 'term'));
    }

    public function create(Request $request)
    {
        $countries = Country::orderBy('sort_order')->get();
        abort_if($countries->isEmpty(), 404);
        $countryId = (int) ($request->query('country_id') ?: optional($countries->firstWhere('is_default', true) ?? $countries->first())->id);

        return view('admin.blog.posts.create', [
            'countries' => $countries,
            'countryId' => $countryId,
            'categories' => BlogCategory::where('country_id', $countryId)->orderBy('name')->get(),
            'authors' => BlogAuthor::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $countryId = (int) $request->input('country_id');
        $data = $request->validate([
            'country_id' => 'required|exists:countries,id',
            'title' => 'required|string|max:200',
            'slug' => $this->slugRules($countryId, null, false),
            'blog_category_id' => ['nullable', Rule::exists('blog_categories', 'id')->where('country_id', $countryId)],
            'blog_author_id' => 'nullable|exists:blog_authors,id',
        ]);
        $data['slug'] = ($data['slug'] ?? null) ?: $this->freeSlug($countryId, Str::limit(Str::slug($data['title']), 90, '') ?: 'post');

        $post = BlogPost::create($data + ['status' => 'draft']);

        return redirect()->route('admin.blog.posts.edit', $post)->with(['alert_type' => 'success', 'alert_message' => 'Draft created. Add sections below.']);
    }

    public function edit(BlogPost $post)
    {
        $post->load(['country', 'sections', 'tags']);

        return view('admin.blog.posts.edit', [
            'post' => $post,
            'types' => BlogSectionTypes::all(),
            'categories' => BlogCategory::where('country_id', $post->country_id)->orderBy('name')->get(),
            'authors' => BlogAuthor::orderBy('name')->get(),
            'allTags' => BlogTag::where('country_id', $post->country_id)->orderBy('name')->pluck('name'),
        ]);
    }

    public function update(Request $request, BlogPost $post)
    {
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'title_highlight' => 'nullable|string|max:200',
            'slug' => $this->slugRules($post->country_id, $post, true),
            'status' => 'required|in:draft,published',
            'published_at' => 'nullable|date',
            'blog_category_id' => ['nullable', Rule::exists('blog_categories', 'id')->where('country_id', $post->country_id)],
            'blog_author_id' => 'nullable|exists:blog_authors,id',
            'tags' => 'nullable|string|max:500',
            'eyebrow' => 'nullable|string|max:100',
            'lead' => 'nullable|string|max:2000',
            'excerpt' => 'nullable|string|max:500',
            'feature_image' => 'nullable|string|max:2048',
            'feature_image_alt' => 'nullable|string|max:255',
            'cta_label' => 'nullable|string|max:60',
            'cta_url' => 'nullable|string|max:2048',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:1000',
            'canonical_url' => 'nullable|url|max:2048',
        ]);
        $tags = $data['tags'] ?? '';
        unset($data['tags']);

        foreach (['show_toc', 'allow_comments', 'noindex'] as $flag) {
            $data[$flag] = $request->boolean($flag);
        }
        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = $post->published_at ?: now();
        }

        $wasLive = $post->isLive();
        $oldSlug = $post->slug;

        DB::transaction(function () use ($post, $data, $tags, $wasLive, $oldSlug) {
            $post->fill($data);
            $contentChanged = $post->isDirty(self::CONTENT_FIELDS);
            $post->save();
            $post->syncTagNames($tags);

            if ($wasLive && $contentChanged) {
                $post->touchContent();
            }

            // A slug that is in use again must not redirect elsewhere.
            BlogRedirect::where('country_id', $post->country_id)->where('old_slug', $post->slug)->delete();
            if ($wasLive && $oldSlug !== $post->slug) {
                BlogRedirect::updateOrCreate(
                    ['country_id' => $post->country_id, 'old_slug' => $oldSlug],
                    ['blog_post_id' => $post->id]
                );
            }
        });

        $message = ['draft' => 'Saved as draft.', 'scheduled' => 'Saved. Scheduled for ' . optional($post->published_at)->format('d M Y, H:i') . '.', 'published' => 'Saved and published.'][$post->state()];

        return redirect()->route('admin.blog.posts.edit', $post)->with(['alert_type' => 'success', 'alert_message' => $message]);
    }

    public function destroy(BlogPost $post)
    {
        $countryId = $post->country_id;
        $post->delete();

        return redirect()->route('admin.blog.posts.index', ['country_id' => $countryId])->with(['alert_type' => 'success', 'alert_message' => 'Post deleted.']);
    }

    /** Copy a post with its sections and tags into any country, as a draft. Also the way to reuse a layout. */
    public function duplicate(Request $request, BlogPost $post)
    {
        $request->validate(['country_id' => 'required|exists:countries,id']);
        $countryId = (int) $request->input('country_id');

        $copy = $post->replicate(['published_at', 'content_updated_at', 'canonical_url']);
        $copy->country_id = $countryId;
        $copy->slug = $this->freeSlug($countryId, $post->slug);
        $copy->status = 'draft';

        if ($post->category && $countryId !== $post->country_id) {
            $copy->blog_category_id = BlogCategory::firstOrCreate(
                ['country_id' => $countryId, 'slug' => $post->category->slug],
                ['name' => $post->category->name, 'description' => $post->category->description]
            )->id;
        }

        DB::transaction(function () use ($post, $copy) {
            $copy->save();
            foreach ($post->sections as $section) {
                $copy->sections()->create($section->only(['type', 'content', 'sort_order', 'is_visible']));
            }
            $copy->syncTagNames($post->tags->pluck('name')->implode(','));
        });

        return redirect()->route('admin.blog.posts.edit', $copy)->with(['alert_type' => 'success', 'alert_message' => 'Post copied as a draft.']);
    }

    private function slugRules(int $countryId, ?BlogPost $post, bool $required): array
    {
        return [$required ? 'required' : 'nullable', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', 'max:100',
            Rule::unique('blog_posts', 'slug')->where('country_id', $countryId)->ignore($post?->id)];
    }

    private function freeSlug(int $countryId, string $base): string
    {
        $slug = $base;
        for ($i = 2; BlogPost::where('country_id', $countryId)->where('slug', $slug)->exists(); $i++) {
            $slug = $base . '-' . $i;
        }

        return $slug;
    }
}
