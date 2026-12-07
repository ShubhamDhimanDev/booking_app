@php
    $author = $post->author;
    $text = trim($data['text'] ?? '') !== '' ? $data['text'] : optional($author)->bio;
@endphp
<section class="bl-section" @if($anchor) id="{{ $anchor }}" @endif>
    <div class="bl-about {{ optional($author)->photo ? '' : 'no-photo' }}">
        @if(optional($author)->photo)
            <div class="bl-avatar"><img src="{{ $author->photo }}" alt="{{ $author->name }}" loading="lazy" decoding="async"></div>
        @endif
        <div>
            @if(! empty($data['heading']))
                <h2>{{ $data['heading'] }}</h2>
            @endif
            <div class="bl-about-text">{!! \App\Cms\BlogDocument::paragraphs($text) !!}</div>
            @if(! empty($data['stats']))
                <div class="bl-stats">
                    @foreach($data['stats'] as $stat)
                        <div><b>{{ $stat['value'] ?? '' }}</b><span>{{ $stat['label'] ?? '' }}</span></div>
                    @endforeach
                </div>
            @endif
            @if(! empty($data['note']))
                <p class="bl-note">{!! \App\Cms\BlogDocument::inline($data['note']) !!}</p>
            @endif
        </div>
    </div>
</section>
