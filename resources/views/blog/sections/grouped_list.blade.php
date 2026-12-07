<section class="bl-section" @if($anchor) id="{{ $anchor }}" @endif>
    @include('blog.sections._head')
    <div class="bl-groups">
        @php $next = 1; @endphp
        @foreach($data['groups'] ?? [] as $group)
            @php $items = \App\Cms\BlogDocument::lines($group['items'] ?? ''); @endphp
            <div class="bl-group">
                <h3>@if(! empty($group['icon']))<span aria-hidden="true">{{ $group['icon'] }}</span>@endif {{ $group['title'] ?? '' }}</h3>
                <ol start="{{ ($data['numbering'] ?? '') === 'restart' ? 1 : $next }}">
                    @foreach($items as $item)
                        <li>{!! \App\Cms\BlogDocument::inline($item) !!}</li>
                    @endforeach
                </ol>
            </div>
            @php $next += count($items); @endphp
        @endforeach
    </div>
    @if(! empty($data['tip']))
        <div class="bl-tip"><span aria-hidden="true">💡</span><p>{!! \App\Cms\BlogDocument::inline($data['tip']) !!}</p></div>
    @endif
</section>
