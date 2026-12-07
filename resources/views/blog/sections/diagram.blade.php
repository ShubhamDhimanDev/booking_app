<section class="bl-section" @if($anchor) id="{{ $anchor }}" @endif>
    @include('blog.sections._head')
    <div class="bl-tree">
        <ul class="bl-leaves">
            @foreach(\App\Cms\BlogDocument::lines($data['problems'] ?? '') as $problem)
                <li>{{ $problem }}</li>
            @endforeach
        </ul>
        <div class="bl-trunk" aria-hidden="true"></div>
        <p class="bl-root">{{ $data['root'] ?? '' }}</p>
    </div>
    {!! \App\Cms\BlogDocument::paragraphs($data['outro'] ?? '') !!}
</section>
