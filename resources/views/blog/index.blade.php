@extends('blog.layout')

@php
    $canonical = url()->current() . ($posts->currentPage() > 1 ? '?page=' . $posts->currentPage() : '');
@endphp

@section('seo')
    <title>{{ $heading }}{{ $posts->currentPage() > 1 ? ' – page ' . $posts->currentPage() : '' }} | {{ config('app.name') }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit($description, 160) }}">
    <link rel="canonical" href="{{ $canonical }}">
    @if($term !== '' || $posts->isEmpty())
        <meta name="robots" content="noindex, follow">
    @endif
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $heading }}">
    <meta property="og:url" content="{{ $canonical }}">
@endsection

@section('content')
    <header class="bl-list-hero">
        <div class="bl-wrap">
            <h1>{{ $heading }}</h1>
            <p>{{ $description }}</p>
        </div>
    </header>

    <div class="bl-wrap bl-toolbar">
        <nav class="bl-chips" aria-label="Categories">
            <a href="{{ route('blog.index', $country->slug) }}" @class(['on' => request()->routeIs('blog.index') && $term === ''])>All</a>
            @foreach($categories as $category)
                <a href="{{ $category->url() }}" @class(['on' => $activeCategory === $category->id])>{{ $category->name }}</a>
            @endforeach
        </nav>
        <form class="bl-search" action="{{ route('blog.index', $country->slug) }}" method="GET" role="search">
            <input type="search" name="q" value="{{ $term }}" placeholder="Search articles" aria-label="Search articles">
            <button class="bl-btn bl-btn-gold" type="submit">Search</button>
        </form>
    </div>

    <div class="bl-wrap bl-posts">
        @foreach($posts as $post)
            <article class="bl-post">
                <div class="bl-thumb">
                    @if($post->feature_image)
                        <img src="{{ $post->feature_image }}" alt="{{ $post->feature_image_alt ?: $post->title }}" loading="lazy" decoding="async">
                    @endif
                </div>
                <div class="bl-post-body">
                    @if($post->category)<span class="bl-kicker">{{ $post->category->name }}</span>@endif
                    <h2><a href="{{ $post->url() }}">{{ $post->title }}</a></h2>
                    <p class="bl-summary">{{ \Illuminate\Support\Str::limit($post->summary(), 140) }}</p>
                    <p class="bl-date">{{ $post->published_at->format('j M Y') }}@if($post->author) · {{ $post->author->name }}@endif</p>
                </div>
            </article>
        @endforeach
    </div>

    @if($posts->isEmpty())
        <div class="bl-wrap bl-end"><p class="bl-muted">{{ $term !== '' ? 'No articles match your search.' : 'No articles yet. Please check back soon.' }}</p></div>
    @endif

    <div class="bl-end">{{ $posts->links('blog.partials.pagination') }}</div>
@endsection
