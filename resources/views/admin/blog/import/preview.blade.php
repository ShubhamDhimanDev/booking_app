@extends('admin.layouts.app')

@section('title', 'Review WordPress import')

@section('content')
@php
    $new = collect($rows)->where('exists', false)->count();
    $old = collect($rows)->where('exists', true)->count();
    $badge = ['published' => 'success', 'scheduled' => 'info', 'draft' => 'secondary'];
@endphp
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0">Review import into {{ $country->name }}</h4>
        <a href="{{ route('admin.blog.import.create', ['country_id' => $country->id]) }}" class="btn btn-light">Start over</a>
    </div>

    <div class="alert alert-info">
        Found <strong>{{ count($rows) }}</strong> {{ \Illuminate\Support\Str::plural('post', count($rows)) }}
        @if($export->siteUrl) from <strong>{{ $export->siteUrl }}</strong>@endif:
        {{ $new }} new{{ $old ? ', ' . $old . ' already on this blog (same address)' : '' }}.
        @if($export->skipped)
            Left out: {{ collect($export->skipped)->map(fn ($n, $what) => $n . ' ' . \Illuminate\Support\Str::plural($what, $n))->implode(', ') }}.
        @endif
    </div>

    <form action="{{ route('admin.blog.import.store', $token) }}" method="POST">
        @csrf
        <input type="hidden" name="country_id" value="{{ $country->id }}">

        <div class="card shadow-sm mb-4">
            <div class="card-header"><h5 class="mb-0">Options</h5></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="status">Publishing</label>
                        <select name="status" id="status" class="form-select">
                            <option value="keep" {{ old('status', $defaults['status']) === 'keep' ? 'selected' : '' }}>Keep WordPress status and dates</option>
                            <option value="draft" {{ old('status', $defaults['status']) === 'draft' ? 'selected' : '' }}>Import everything as drafts</option>
                        </select>
                        <div class="form-text">Published posts keep their original date. Drafts and private posts always come in as drafts.</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="author">Author</label>
                        <select name="author" id="author" class="form-select">
                            <option value="match" {{ old('author', $defaults['author']) === 'match' ? 'selected' : '' }}>
                                Use the WordPress author{{ $export->authors ? ' (' . collect($export->authors)->pluck('name')->implode(', ') . ')' : '' }}
                            </option>
                            @foreach($authors as $author)
                                <option value="{{ $author->id }}" {{ (string) old('author') === (string) $author->id ? 'selected' : '' }}>{{ $author->name }}</option>
                            @endforeach
                            <option value="none" {{ old('author') === 'none' ? 'selected' : '' }}>No author</option>
                        </select>
                        <div class="form-text">WordPress authors are matched by name to your authors, or added.</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="comments">Comments</label>
                        <select name="comments" id="comments" class="form-select">
                            @foreach(['approved' => 'Approved comments only', 'all' => 'Approved + waiting for approval', 'none' => 'Do not import comments'] as $value => $label)
                                <option value="{{ $value }}" {{ old('comments', $defaults['comments']) === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        <div class="form-text">Spam, pingbacks and trackbacks are never imported. Waiting comments stay pending here until you approve them.</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="existing">When the address is already used</label>
                        <select name="existing" id="existing" class="form-select">
                            <option value="skip" {{ old('existing', $defaults['existing']) === 'skip' ? 'selected' : '' }}>Skip it</option>
                            <option value="update" {{ old('existing', $defaults['existing']) === 'update' ? 'selected' : '' }}>Replace its content and sections</option>
                        </select>
                        <div class="form-text">Replacing discards any edits made to that post here. Its status and date stay.</div>
                    </div>
                    <div class="col-md-8 d-flex flex-column justify-content-end gap-2">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" name="images" id="images" value="1" {{ old('images', $defaults['images']) ? 'checked' : '' }}>
                            <label class="form-check-label" for="images">Copy images into the media library <span class="text-muted">(only from {{ $export->host() ?: 'the old site' }}; slower, and the old site must still be online)</span></label>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" name="lead_image" id="lead_image" value="1" {{ old('lead_image', $defaults['lead_image']) ? 'checked' : '' }}>
                            <label class="form-check-label" for="lead_image">Use the first image as the featured image <span class="text-muted">(when WordPress has no featured image and the post opens with a picture; it moves out of the text)</span></label>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 40px;"><input type="checkbox" class="form-check-input" id="all" aria-label="Select all" checked></th>
                            <th>Post</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Sections</th>
                            <th>Comments</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $row)
                            <tr>
                                <td><input type="checkbox" class="form-check-input pick" name="ids[]" value="{{ $row['id'] }}" aria-label="Import {{ $row['title'] }}" {{ ! $row['exists'] && (! is_array(old('ids')) || in_array($row['id'], old('ids'))) ? 'checked' : '' }}></td>
                                <td style="white-space: normal; min-width: 280px;">
                                    {{ $row['title'] }}
                                    <div class="text-muted small">/{{ $country->slug }}/blog/{{ $row['slug'] }}
                                        @if($row['exists']) <span class="badge bg-warning text-dark">Already on this blog</span> @endif
                                    </div>
                                </td>
                                <td><span class="badge bg-{{ $badge[$row['state']] }}">{{ ucfirst($row['state']) }}</span></td>
                                <td>{{ $row['date'] ? $row['date']->format('d M Y') : '—' }}</td>
                                <td>{{ $row['sections'] }}</td>
                                <td class="small">
                                    @php $c = $row['comments']; @endphp
                                    {{ $c['approved'] }} approved @if($c['pending']), {{ $c['pending'] }} waiting @endif @if($c['spam']), <span class="text-muted">{{ $c['spam'] }} spam</span> @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3 d-flex align-items-center gap-3">
            <button class="btn btn-primary">Import selected posts</button>
            <span class="text-muted small" id="count"></span>
        </div>
    </form>
</div>

<script>
    (function () {
        var all = document.getElementById('all'), picks = Array.prototype.slice.call(document.querySelectorAll('.pick')), label = document.getElementById('count');
        function update() {
            var n = picks.filter(function (p) { return p.checked; }).length;
            label.textContent = n + ' of ' + picks.length + ' selected';
            all.checked = n === picks.length;
        }
        all.addEventListener('change', function () { picks.forEach(function (p) { p.checked = all.checked; }); update(); });
        picks.forEach(function (p) { p.addEventListener('change', update); });
        update();
    })();
</script>
@endsection
