@php $items = \App\Cms\BlogDocument::lines($data['items'] ?? ''); @endphp
@if($items)
    <section class="bl-section bl-takeaways" @if($anchor) id="{{ $anchor }}" @endif>
        <h2>{{ ($data['heading'] ?? '') ?: 'Key takeaways' }}</h2>
        <ul>
            @foreach($items as $item)
                <li>{!! \App\Cms\BlogDocument::inline($item) !!}</li>
            @endforeach
        </ul>
    </section>
@endif
