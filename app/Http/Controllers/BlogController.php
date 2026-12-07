<?php

namespace App\Http\Controllers;

use App\Cms\BlogDocument;
use App\Cms\BlogSchema;
use App\Models\BlogAuthor;
use App\Models\BlogCategory;
use App\Models\BlogComment;
use App\Models\BlogPost;
use App\Models\BlogRedirect;
use App\Models\BlogTag;
use App\Models\Country;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Validator;

class BlogController extends Controller
{
    private const PER_PAGE = 9;

    private const COUNTRY_COOKIE_MINUTES = 60 * 24 * 365;

    /** More links than this and a comment goes straight to spam. */
    private const MAX_COMMENT_LINKS = 2;

    /** `/{country}/blog` (with optional ?q= search) */
    public function index(Request $request, Country $cmsCountry)
    {
        $term = trim((string) $request->query('q'));
        $query = $this->livePosts($request, $cmsCountry);

        if ($term !== '') {
            $like = '%' . addcslashes($term, '%_\\') . '%';
            $query->where(fn ($q) => $q->where('title', 'like', $like)
                ->orWhere('excerpt', 'like', $like)
                ->orWhere('lead', 'like', $like));
        }

        return $this->listing($request, $cmsCountry, $query, [
            'heading' => $term !== '' ? 'Search results for “' . $term . '”' : 'Blog',
            'description' => 'Articles and guides from ' . config('app.name') . '.',
            'term' => $term,
        ]);
    }

    public function category(Request $request, Country $cmsCountry, string $slug)
    {
        $category = BlogCategory::where('country_id', $cmsCountry->id)->where('slug', $slug)->firstOrFail();

        return $this->listing($request, $cmsCountry, $this->livePosts($request, $cmsCountry)->where('blog_category_id', $category->id), [
            'heading' => $category->name,
            'description' => $category->description ?: 'Articles about ' . $category->name . '.',
            'activeCategory' => $category->id,
        ]);
    }

    public function tag(Request $request, Country $cmsCountry, string $slug)
    {
        $tag = BlogTag::where('country_id', $cmsCountry->id)->where('slug', $slug)->firstOrFail();

        return $this->listing($request, $cmsCountry, $this->livePosts($request, $cmsCountry)->whereHas('tags', fn ($q) => $q->where('blog_tags.id', $tag->id)), [
            'heading' => '#' . $tag->name,
            'description' => 'Articles tagged ' . $tag->name . '.',
        ]);
    }

    public function author(Request $request, Country $cmsCountry, string $slug)
    {
        $author = BlogAuthor::where('slug', $slug)->firstOrFail();

        return $this->listing($request, $cmsCountry, $this->livePosts($request, $cmsCountry)->where('blog_author_id', $author->id), [
            'heading' => 'Articles by ' . $author->name,
            'description' => $author->bio ?: 'Articles by ' . $author->name . '.',
        ]);
    }

    /** `/{country}/blog/{slug}` */
    public function show(Request $request, Country $cmsCountry, string $slug)
    {
        $preview = $this->isPreview($request);
        $this->guardCountry($request, $cmsCountry);

        $query = BlogPost::with(['sections', 'category', 'author', 'tags'])->where('country_id', $cmsCountry->id)->where('slug', $slug);
        $post = ($preview ? $query : $query->live())->first();

        if (! $post) {
            $redirect = BlogRedirect::with('post')->where('country_id', $cmsCountry->id)->where('old_slug', $slug)->first();
            abort_unless($redirect && $redirect->post && $redirect->post->isLive(), 404);

            return redirect($redirect->post->setRelation('country', $cmsCountry)->url(), 301);
        }

        $post->setRelation('country', $cmsCountry);
        $post->category?->setRelation('country', $cmsCountry);
        $this->rememberCountry($request, $cmsCountry);

        $document = BlogDocument::for($post);

        // Same slug live in another country -> hreflang alternates.
        $alternates = BlogPost::with('country')->live()
            ->where('slug', $post->slug)->where('country_id', '!=', $cmsCountry->id)
            ->whereHas('country', fn ($q) => $q->where('is_active', true))
            ->get();

        $comments = $post->comments()->approved()->whereNull('parent_id')
            ->with(['replies' => fn ($q) => $q->approved()])
            ->orderBy('created_at')->orderBy('id')->get();

        return view('blog.show', [
            'country' => $cmsCountry,
            'post' => $post,
            'document' => $document,
            'schema' => BlogSchema::forPost($post, $document),
            'alternates' => $alternates,
            'related' => $this->related($post),
            'comments' => $comments,
            'preview' => $preview,
        ]);
    }

    /** Public comment form. Everything is held for moderation. */
    public function comment(Request $request, Country $cmsCountry, string $slug)
    {
        abort_unless($cmsCountry->is_active, 404);
        $post = BlogPost::live()->where('country_id', $cmsCountry->id)->where('slug', $slug)->firstOrFail();
        abort_unless($post->allow_comments, 404);

        $back = $post->setRelation('country', $cmsCountry)->url() . '#comments';
        $done = fn () => redirect($back)->with('comment_success', 'Thank you! Your comment will appear once it has been approved.');

        // Honeypot: bots fill it, humans never see it. Pretend success.
        if ($request->filled('website')) {
            return $done();
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:255',
            'body' => 'required|string|min:3|max:3000',
        ], [], ['body' => 'comment']);

        if ($validator->fails()) {
            return redirect($back)->withErrors($validator)->withInput();
        }

        $data = $validator->validated();
        $links = preg_match_all('~(https?://|www\.|<a\s)~i', $data['body'] . ' ' . $data['name']);

        BlogComment::create($data + [
            'blog_post_id' => $post->id,
            'status' => $links > self::MAX_COMMENT_LINKS ? 'spam' : 'pending',
            'ip' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
        ]);

        return $done();
    }

    /** Admins may preview drafts, scheduled posts and inactive countries with ?preview=1. */
    private function isPreview(Request $request): bool
    {
        return $request->boolean('preview') && $request->user() && $request->user()->hasAnyRole(['admin', 'owner', 'team-member']);
    }

    private function guardCountry(Request $request, Country $country): void
    {
        abort_unless($country->is_active || $this->isPreview($request), 404);
    }

    private function rememberCountry(Request $request, Country $country): void
    {
        if (! $this->isPreview($request)) {
            Cookie::queue('country', $country->slug, self::COUNTRY_COOKIE_MINUTES);
        }
    }

    private function livePosts(Request $request, Country $country)
    {
        $this->guardCountry($request, $country);

        return BlogPost::with(['category', 'author'])->live()
            ->where('country_id', $country->id)
            ->orderByDesc('published_at')->orderByDesc('id');
    }

    private function listing(Request $request, Country $country, $query, array $meta)
    {
        $posts = $query->paginate(self::PER_PAGE)->withQueryString();
        $posts->getCollection()->each->setRelation('country', $country);
        $this->rememberCountry($request, $country);

        return view('blog.index', $meta + [
            'country' => $country,
            'posts' => $posts,
            'term' => '',
            'activeCategory' => null,
            'categories' => BlogCategory::where('country_id', $country->id)
                ->whereHas('posts', fn ($q) => $q->live())
                ->orderBy('name')->get()->each->setRelation('country', $country),
        ]);
    }

    /** Up to three live posts: shared tags weigh most, then same category, then recency. */
    private function related(BlogPost $post)
    {
        $tagIds = $post->tags->pluck('id')->all();

        return BlogPost::with(['category', 'tags'])->live()
            ->where('country_id', $post->country_id)->where('id', '!=', $post->id)
            ->orderByDesc('published_at')->limit(100)->get()
            ->sortByDesc(fn ($p) => [
                $p->tags->pluck('id')->intersect($tagIds)->count() * 2
                    + ($post->blog_category_id && $p->blog_category_id === $post->blog_category_id ? 1 : 0),
                $p->published_at->timestamp,
            ])
            ->take(3)->values()
            ->each->setRelation('country', $post->country);
    }
}
