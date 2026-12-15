@extends('admin.layouts.app')

@section('title', 'Blog posts')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h4 class="mb-0">Blog posts</h4>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.blog.taxonomy.index', ['country_id' => $countryId]) }}" class="btn btn-outline-secondary">Categories &amp; tags</a>
            <a href="{{ route('admin.blog.authors.index') }}" class="btn btn-outline-secondary">Authors</a>
            <a href="{{ route('admin.blog.comments.index') }}" class="btn btn-outline-secondary">Comments</a>
            <a href="{{ route('admin.blog.import.create', ['country_id' => $countryId]) }}" class="btn btn-outline-secondary">Import from WordPress</a>
            <a href="{{ route('admin.blog.posts.create', ['country_id' => $countryId]) }}" class="btn btn-primary">+ New post</a>
        </div>
    </div>

    <form method="GET" class="mb-3 d-flex flex-wrap align-items-center gap-2">
        <select name="country_id" class="form-select" style="max-width: 280px;" onchange="this.form.submit()" aria-label="Country">
            @foreach($countries as $c)
                <option value="{{ $c->id }}" {{ (string) $countryId === (string) $c->id ? 'selected' : '' }}>{{ $c->name }} (/{{ $c->slug }}/blog)</option>
            @endforeach
        </select>
        <select name="state" class="form-select" style="max-width: 180px;" onchange="this.form.submit()" aria-label="Status">
            <option value="">All statuses</option>
            @foreach(['draft' => 'Drafts', 'scheduled' => 'Scheduled', 'published' => 'Published'] as $key => $label)
                <option value="{{ $key }}" {{ $state === $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        <input type="search" name="q" value="{{ $term }}" class="form-control" style="max-width: 260px;" placeholder="Search by title">
        <button class="btn btn-outline-primary">Search</button>
    </form>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Status</th>
                        <th>Publish date</th>
                        <th>Comments</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($posts as $post)
                        <tr>
                            <td style="white-space: normal; min-width: 260px;">
                                <a href="{{ route('admin.blog.posts.edit', $post) }}">{{ $post->title }}</a>
                                <div class="text-muted small">/{{ $post->country->slug }}/blog/{{ $post->slug }} &middot; {{ $post->sections_count }} sections</div>
                            </td>
                            <td>{{ $post->category->name ?? '—' }}</td>
                            <td><span class="badge bg-{{ ['published' => 'success', 'scheduled' => 'info', 'draft' => 'secondary'][$post->state()] }}">{{ ucfirst($post->state()) }}</span></td>
                            <td>{{ $post->published_at ? $post->published_at->format('d M Y, H:i') : '—' }}</td>
                            <td>@if($post->pending_count) <a href="{{ route('admin.blog.comments.index') }}" class="badge bg-warning text-dark">{{ $post->pending_count }} pending</a> @else — @endif</td>
                            <td class="text-end">
                                <a href="{{ $post->url() }}{{ $post->isLive() ? '' : '?preview=1' }}" target="_blank" class="btn btn-sm btn-outline-secondary">{{ $post->isLive() ? 'View' : 'Preview' }}</a>
                                <form action="{{ route('admin.blog.posts.duplicate', $post) }}" method="POST" class="d-inline-flex gap-1">
                                    @csrf
                                    <select name="country_id" class="form-select form-select-sm" style="width: 120px;" title="Copy to country">
                                        @foreach($countries as $c)
                                            <option value="{{ $c->id }}" {{ $c->id === $post->country_id ? 'selected' : '' }}>{{ $c->name }}</option>
                                        @endforeach
                                    </select>
                                    <button class="btn btn-sm btn-outline-secondary">Copy to</button>
                                </form>
                                <form action="{{ route('admin.blog.posts.destroy', $post) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this post and its comments?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No posts found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $posts->links() }}</div>
</div>
@endsection
