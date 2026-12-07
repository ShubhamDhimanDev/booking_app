@if(! empty($data['text']))
    <aside class="bl-section bl-tip">
        <span aria-hidden="true">{{ ($data['icon'] ?? '') ?: '💡' }}</span>
        <div>{!! \App\Cms\BlogDocument::paragraphs($data['text']) !!}</div>
    </aside>
@endif
