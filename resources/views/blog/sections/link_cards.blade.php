<section class="bl-section" @if($anchor) id="{{ $anchor }}" @endif>
    @include('blog.sections._head')
    <div class="bl-related">
        @foreach($data['items'] ?? [] as $item)
            @if(! empty($item['url']))
                <a href="{{ $item['url'] }}"><b>{{ ($item['title'] ?? '') ?: $item['url'] }}</b><span>{{ $item['text'] ?? '' }}</span></a>
            @endif
        @endforeach
    </div>
</section>
