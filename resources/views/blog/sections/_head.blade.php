{{-- Heading + optional intro shared by most section types. --}}
@if(! empty($data['heading']))
    <h2>{{ $data['heading'] }}</h2>
@endif
@if(! empty($data['intro']))
    {!! \App\Cms\BlogDocument::paragraphs($data['intro']) !!}
@endif
