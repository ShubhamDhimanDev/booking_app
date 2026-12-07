@if(! empty($data['image']))
    <figure class="bl-section bl-figure">
        <img src="{{ $data['image'] }}" alt="{{ $data['alt'] ?? '' }}" loading="lazy" decoding="async">
        @if(! empty($data['caption']))
            <figcaption>{{ $data['caption'] }}</figcaption>
        @endif
    </figure>
@endif
