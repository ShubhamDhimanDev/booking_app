@php
    $columns = trim($data['columns'] ?? '') !== '' ? \App\Cms\BlogDocument::cells($data['columns']) : [];
    $rows = array_map([\App\Cms\BlogDocument::class, 'cells'], \App\Cms\BlogDocument::lines($data['rows'] ?? ''));
@endphp
<section class="bl-section" @if($anchor) id="{{ $anchor }}" @endif>
    @include('blog.sections._head')
    <div class="bl-table-wrap">
        <table class="bl-table">
            @if(! empty($data['caption']))
                <caption>{{ $data['caption'] }}</caption>
            @endif
            @if($columns)
                <thead><tr>@foreach($columns as $column)<th scope="col">{{ $column }}</th>@endforeach</tr></thead>
            @endif
            <tbody>
                @foreach($rows as $cells)
                    <tr>
                        @foreach($cells as $cell)
                            @if($loop->first)
                                <th scope="row">{!! \App\Cms\BlogDocument::inline($cell) !!}</th>
                            @else
                                <td>{!! \App\Cms\BlogDocument::inline($cell) !!}</td>
                            @endif
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
