<section class="bl-section" @if($anchor) id="{{ $anchor }}" @endif>
    @include('blog.sections._head')
    <div class="bl-cards">
        @foreach($data['items'] ?? [] as $item)
            <div class="bl-card">
                <div class="bl-n" aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</div>
                <h3>{{ $item['title'] ?? '' }}</h3>
                <p>{!! \App\Cms\BlogDocument::inline($item['text'] ?? '') !!}</p>
            </div>
        @endforeach
    </div>
</section>
