<section class="bl-section bl-prose" @if($anchor) id="{{ $anchor }}" @endif>
    @include('blog.sections._head')
    {!! $data['body'] ?? '' !!}
</section>
