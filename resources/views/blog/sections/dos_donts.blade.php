<section class="bl-section" @if($anchor) id="{{ $anchor }}" @endif>
    @include('blog.sections._head')
    <div class="bl-cc">
        @foreach(['yes', 'no'] as $side)
            <div class="{{ $side }}">
                <h3>{{ $data[$side . '_title'] ?? '' }}</h3>
                <ul>
                    @foreach(\App\Cms\BlogDocument::lines($data[$side . '_items'] ?? '') as $item)
                        <li>{!! \App\Cms\BlogDocument::inline($item) !!}</li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </div>
</section>
