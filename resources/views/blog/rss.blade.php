{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
<channel>
    <title>{{ config('app.name') }} – Blog</title>
    <link>{{ route('blog.index', $country->slug) }}</link>
    <description>Latest articles from {{ config('app.name') }}</description>
    <language>{{ strtolower(\App\Cms\BlogSchema::language($country->slug)) }}</language>
    <atom:link href="{{ route('blog.rss', $country->slug) }}" rel="self" type="application/rss+xml"/>
@foreach($posts as $post)
    <item>
        <title>{{ $post->title }}</title>
        <link>{{ $post->url() }}</link>
        <guid isPermaLink="true">{{ $post->url() }}</guid>
        <pubDate>{{ $post->published_at->toRssString() }}</pubDate>
        <description>{{ $post->summary() }}</description>
@if($post->category)
        <category>{{ $post->category->name }}</category>
@endif
    </item>
@endforeach
</channel>
</rss>
