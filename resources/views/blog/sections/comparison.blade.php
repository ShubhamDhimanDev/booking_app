<section class="bl-section" @if($anchor) id="{{ $anchor }}" @endif>
    @include('blog.sections._head')
    <div class="bl-compare">
        <div class="bl-q weak"><b>{{ $data['left_label'] ?? '' }}</b>{!! \App\Cms\BlogDocument::inline($data['left_text'] ?? '') !!}</div>
        <div class="bl-to" aria-hidden="true">→</div>
        <div class="bl-q strong"><b>{{ $data['right_label'] ?? '' }}</b>{!! \App\Cms\BlogDocument::inline($data['right_text'] ?? '') !!}</div>
    </div>
</section>
