<section class="bl-section bl-faq" @if($anchor) id="{{ $anchor }}" @endif>
    @include('blog.sections._head')
    @foreach($data['items'] ?? [] as $item)
        <details @if($loop->first) open @endif>
            <summary><h3>{{ $item['question'] ?? '' }}</h3></summary>
            <div class="bl-answer">{!! \App\Cms\BlogDocument::paragraphs($item['answer'] ?? '') !!}</div>
        </details>
    @endforeach
</section>
