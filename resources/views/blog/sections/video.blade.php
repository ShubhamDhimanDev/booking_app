@if($embed = \App\Cms\BlogDocument::embedUrl($data['url'] ?? ''))
    <section class="bl-section bl-figure" @if($anchor) id="{{ $anchor }}" @endif>
        @include('blog.sections._head')
        <div class="bl-video">
            <iframe src="{{ $embed }}" title="{{ ($data['caption'] ?? '') ?: (($data['heading'] ?? '') ?: 'Video') }}" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
        </div>
        @if(! empty($data['caption']))
            <figcaption>{{ $data['caption'] }}</figcaption>
        @endif
    </section>
@endif
