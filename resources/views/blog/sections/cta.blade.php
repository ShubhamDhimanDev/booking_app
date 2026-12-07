<section class="bl-section bl-cta" @if($anchor) id="{{ $anchor }}" @endif>
    @if(! empty($data['heading']))
        <h2>{{ $data['heading'] }}</h2>
    @endif
    <div class="bl-muted">{!! \App\Cms\BlogDocument::paragraphs($data['text'] ?? '') !!}</div>
    <div class="bl-row">
        @foreach($data['buttons'] ?? [] as $button)
            @if(! empty($button['label']) && ! empty($button['url']))
                <a class="bl-btn bl-btn-{{ in_array($button['style'] ?? '', ['gold', 'whatsapp', 'outline']) ? $button['style'] : 'gold' }}" href="{{ $button['url'] }}"
                   @if(($button['style'] ?? '') === 'whatsapp') target="_blank" rel="noopener" @endif>{{ $button['label'] }}</a>
            @endif
        @endforeach
    </div>
    @if(! empty($data['disclaimer']))
        <p class="bl-disclaimer">{!! \App\Cms\BlogDocument::inline($data['disclaimer']) !!}</p>
    @endif
</section>
