<?php

namespace App\Cms;

use App\Models\BlogPost;

/** schema.org JSON-LD for a blog post, built from the post itself so it never drifts from the page. */
class BlogSchema
{
    public static function forPost(BlogPost $post, BlogDocument $doc): string
    {
        $country = $post->country;
        $url = $post->canonical();
        $site = url('/');
        $language = $country->slug && str_contains($country->slug, '-') ? self::language($country->slug) : 'en';

        $organization = array_filter([
            '@type' => 'Organization',
            '@id' => $site . '#organization',
            'name' => config('app.name'),
            'url' => $site,
            'logo' => file_exists(public_path('images/AC-Logo.png')) ? asset('images/AC-Logo.png') : null,
        ]);

        $crumbs = [
            ['Home', $country->url()],
            ['Blog', $country->url('blog')],
        ];
        if ($post->category) {
            $crumbs[] = [$post->category->name, $post->category->url()];
        }
        $crumbs[] = [$post->title, null];

        $article = array_filter([
            '@type' => 'BlogPosting',
            '@id' => $url . '#article',
            'headline' => $post->title,
            'description' => $post->meta_description ?: $post->summary(),
            'image' => $post->feature_image ? url($post->feature_image) : null,
            'datePublished' => optional($post->published_at)->toIso8601String(),
            'dateModified' => optional($post->content_updated_at ?: $post->published_at)->toIso8601String(),
            'author' => $post->author
                ? array_filter([
                    '@type' => 'Person',
                    'name' => $post->author->name,
                    'jobTitle' => $post->author->job_title,
                    'url' => $post->author->url ? url($post->author->url) : null,
                ])
                : ['@id' => $site . '#organization'],
            'publisher' => ['@id' => $site . '#organization'],
            'mainEntityOfPage' => $url,
            'articleSection' => $post->category?->name,
            'keywords' => $post->tags->pluck('name')->implode(', ') ?: null,
            'inLanguage' => $language,
        ]);

        $graph = [
            $organization,
            $article,
            [
                '@type' => 'BreadcrumbList',
                '@id' => $url . '#breadcrumb',
                'itemListElement' => array_map(fn ($c, $i) => array_filter([
                    '@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1],
                ]), $crumbs, array_keys($crumbs)),
            ],
        ];

        if ($doc->faqs) {
            $graph[] = [
                '@type' => 'FAQPage',
                '@id' => $url . '#faq',
                'mainEntity' => array_map(fn ($f) => [
                    '@type' => 'Question',
                    'name' => $f['question'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => trim(strip_tags($f['answer']))],
                ], $doc->faqs),
            ];
        }

        // JSON_HEX_TAG keeps "</script>" inside content from closing the tag.
        return json_encode(
            ['@context' => 'https://schema.org', '@graph' => $graph],
            JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );
    }

    /** "en-in" -> "en-IN" */
    public static function language(string $countrySlug): string
    {
        return preg_match('/^([a-z]{2})-([a-z]{2})$/i', $countrySlug, $m)
            ? strtolower($m[1]) . '-' . strtoupper($m[2])
            : 'en';
    }
}
