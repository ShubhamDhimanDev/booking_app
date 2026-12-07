@extends('blog.layout')

@php
    $title = $post->meta_title ?: $post->title;
    $description = $post->meta_description ?: $post->summary();
    $image = $post->feature_image ? url($post->feature_image) : null;

    // The highlighted part of the title is shown in gold.
    $heading = e($post->title);
    if ($post->title_highlight && str_contains($post->title, $post->title_highlight)) {
        $heading = str_replace(e($post->title_highlight), '<em>' . e($post->title_highlight) . '</em>', $heading);
    }

    $showToc = $post->show_toc && count($document->toc) > 1;
    $whatsapp = $document->ctaButton('whatsapp');
@endphp

@section('seo')
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ $post->canonical() }}">
    @if($preview || $post->noindex)
        <meta name="robots" content="noindex, nofollow">
    @else
        <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
    @endif
    @if($alternates->isNotEmpty())
        <link rel="alternate" hreflang="{{ strtolower(\App\Cms\BlogSchema::language($country->slug)) }}" href="{{ $post->url() }}">
        @foreach($alternates as $alt)
            <link rel="alternate" hreflang="{{ strtolower(\App\Cms\BlogSchema::language($alt->country->slug)) }}" href="{{ $alt->url() }}">
        @endforeach
    @endif
    @if($post->author)
        <meta name="author" content="{{ $post->author->name }}">
    @endif
    <meta property="og:type" content="article">
    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ $post->canonical() }}">
    <meta name="twitter:card" content="{{ $image ? 'summary_large_image' : 'summary' }}">
    <meta name="twitter:title" content="{{ $title }}">
    <meta name="twitter:description" content="{{ $description }}">
    @if($image)
        <meta property="og:image" content="{{ $image }}">
        <meta property="og:image:alt" content="{{ $post->feature_image_alt ?: $post->title }}">
        <meta name="twitter:image" content="{{ $image }}">
        <link rel="preload" as="image" href="{{ $image }}">
    @endif
    @if($post->published_at)
        <meta property="article:published_time" content="{{ $post->published_at->toIso8601String() }}">
        <meta property="article:modified_time" content="{{ ($post->content_updated_at ?: $post->published_at)->toIso8601String() }}">
    @endif
    @if($post->category)
        <meta property="article:section" content="{{ $post->category->name }}">
    @endif
    @foreach($post->tags as $tag)
        <meta property="article:tag" content="{{ $tag->name }}">
    @endforeach
    <script type="application/ld+json">{!! $schema !!}</script>
@endsection

@section('content')
    @if($preview && ! $post->isLive())
        <div class="bl-preview">Preview: this post is {{ $post->state() === 'scheduled' ? 'scheduled for ' . $post->published_at->format('d M Y, H:i') : 'a draft' }} and visitors cannot see it.</div>
    @endif

    <header class="bl-hero">
        <div class="bl-wrap">
            <nav class="bl-crumbs" aria-label="Breadcrumb">
                <ol>
                    <li><a href="{{ $country->url() }}">Home</a></li>
                    <li><a href="{{ route('blog.index', $country->slug) }}">Blog</a></li>
                    @if($post->category)
                        <li><a href="{{ $post->category->url() }}">{{ $post->category->name }}</a></li>
                    @endif
                    <li aria-current="page">{{ $post->title }}</li>
                </ol>
            </nav>
            <div class="bl-hero-grid {{ $image ? 'has-image' : '' }}">
                <div>
                    @if($post->eyebrow ?: $post->category?->name)
                        <span class="bl-eyebrow">{{ $post->eyebrow ?: $post->category->name }}</span>
                    @endif
                    <h1>{!! $heading !!}</h1>
                    @if($post->lead)
                        <p class="bl-lead">{!! \App\Cms\BlogDocument::inline($post->lead) !!}</p>
                    @endif
                    <div class="bl-byline">
                        @if($post->author)
                            <span>By <a href="{{ route('blog.author', [$country->slug, $post->author->slug]) }}" rel="author">{{ $post->author->name }}</a></span>
                        @endif
                        @if($post->published_at)
                            <span>Published <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('j M Y') }}</time></span>
                        @endif
                        @if($updated = $post->updatedOn())
                            <span>Updated <time datetime="{{ $updated->toDateString() }}">{{ $updated->format('j M Y') }}</time></span>
                        @endif
                        <span>{{ $document->minutes }} min read</span>
                    </div>
                    @if($post->cta_label && $post->cta_url)
                        <a class="bl-btn bl-btn-gold" href="{{ $post->cta_url }}">{{ $post->cta_label }}</a>
                    @endif
                </div>
                @if($image)
                    <figure class="bl-hero-img">
                        <img src="{{ $image }}" alt="{{ $post->feature_image_alt ?: $post->title }}" fetchpriority="high" decoding="async">
                    </figure>
                @endif
            </div>
        </div>
    </header>

    <div class="bl-wrap bl-layout {{ $showToc ? '' : 'no-toc' }}">
        @if($showToc)
            <aside class="bl-toc" aria-labelledby="toc-title">
                <h2 id="toc-title">On this page</h2>
                <ol>
                    @foreach($document->toc as $entry)
                        <li><a href="#{{ $entry['id'] }}">{{ $entry['label'] }}</a></li>
                    @endforeach
                </ol>
                @if($post->cta_label && $post->cta_url)
                    <a class="bl-btn bl-btn-gold" href="{{ $post->cta_url }}">{{ $post->cta_label }}</a>
                @endif
            </aside>
        @endif

        <article class="bl-article">
            @foreach($document->blocks as $block)
                @includeIf('blog.sections.' . $block['type'], ['data' => $block['data'], 'anchor' => $block['anchor']])
            @endforeach

            @if($post->tags->isNotEmpty())
                <ul class="bl-tags" aria-label="Tags">
                    @foreach($post->tags as $tag)
                        <li><a href="{{ route('blog.tag', [$country->slug, $tag->slug]) }}" rel="tag">#{{ $tag->name }}</a></li>
                    @endforeach
                </ul>
            @endif

            @if($related->isNotEmpty())
                <section class="bl-section" aria-labelledby="h-more">
                    <h2 id="h-more">More articles</h2>
                    <div class="bl-related">
                        @foreach($related as $item)
                            <a href="{{ $item->url() }}"><b>{{ $item->title }}</b><span>{{ \Illuminate\Support\Str::limit($item->summary(), 100) }}</span></a>
                        @endforeach
                    </div>
                </section>
            @endif

            @include('blog.partials.comments')
        </article>
    </div>

    @if($post->cta_label && $post->cta_url)
        <div class="bl-mbar">
            <a class="bl-btn bl-btn-gold" href="{{ $post->cta_url }}">{{ $post->cta_label }}</a>
            @if($whatsapp)
                <a class="bl-btn bl-btn-whatsapp" href="{{ $whatsapp['url'] }}" rel="noopener" target="_blank">WhatsApp</a>
            @endif
        </div>
    @endif
@endsection

@push('scripts')
<script>
    // Highlight the current section in "On this page".
    (function () {
        var links = [].slice.call(document.querySelectorAll('.bl-toc ol a'));
        if (!links.length || !('IntersectionObserver' in window)) return;
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                links.forEach(function (link) { link.classList.toggle('on', link.getAttribute('href') === '#' + entry.target.id); });
            });
        }, { rootMargin: '-20% 0px -70% 0px' });
        links.forEach(function (link) {
            var target = document.getElementById(link.getAttribute('href').slice(1));
            if (target) observer.observe(target);
        });
    })();
</script>
@endpush
