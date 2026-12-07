<section class="bl-section" @if($anchor) id="{{ $anchor }}" @endif>
    @include('blog.sections._head')
    <ol class="bl-steps">
        @foreach($data['items'] ?? [] as $item)
            <li>
                <h3>{{ $item['title'] ?? '' }}</h3>
                <p>{!! \App\Cms\BlogDocument::inline($item['text'] ?? '') !!}</p>
            </li>
        @endforeach
    </ol>
</section>
