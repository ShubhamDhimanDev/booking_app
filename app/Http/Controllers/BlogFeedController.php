<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\Country;

class BlogFeedController extends Controller
{
    /** RSS 2.0 feed of a country's latest posts. */
    public function rss(Country $cmsCountry)
    {
        abort_unless($cmsCountry->is_active, 404);

        $posts = BlogPost::with(['author', 'category'])->live()
            ->where('country_id', $cmsCountry->id)
            ->orderByDesc('published_at')->limit(20)->get()
            ->each->setRelation('country', $cmsCountry);

        return response()
            ->view('blog.rss', ['country' => $cmsCountry, 'posts' => $posts])
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }

    /** One sitemap for every country's blog. Posts that are noindex or canonical elsewhere are left out. */
    public function sitemap()
    {
        $posts = BlogPost::with('country')->live()
            ->where('noindex', false)
            ->whereNull('canonical_url')
            ->whereHas('country', fn ($q) => $q->where('is_active', true))
            ->orderByDesc('published_at')->get();

        $urls = [];
        foreach ($posts->groupBy('country_id') as $group) {
            $urls[] = [
                'loc' => $group->first()->country->url('blog'),
                'lastmod' => $group->map(fn ($p) => $p->content_updated_at ?: $p->published_at)->max(),
            ];
            foreach ($group as $post) {
                $urls[] = ['loc' => $post->url(), 'lastmod' => $post->content_updated_at ?: $post->published_at];
            }
        }

        return response()
            ->view('blog.sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
