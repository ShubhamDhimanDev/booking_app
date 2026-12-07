@extends('admin.layouts.app')

@section('title', 'Blog categories and tags')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0">Categories &amp; tags</h4>
        <a href="{{ route('admin.blog.posts.index', ['country_id' => $countryId]) }}" class="btn btn-light">Back to posts</a>
    </div>

    <form method="GET" class="mb-3">
        <select name="country_id" class="form-select" style="max-width: 240px;" onchange="this.form.submit()" aria-label="Country">
            @foreach($countries as $c)
                <option value="{{ $c->id }}" {{ (string) $countryId === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
            @endforeach
        </select>
    </form>

    <div class="card shadow-sm mb-4">
        <div class="card-header"><h5 class="mb-0">Categories</h5></div>
        <div class="card-body">
            @foreach($categories as $category)
                <div class="d-flex flex-wrap gap-2 align-items-start mb-2">
                    <form action="{{ route('admin.blog.categories.update', $category) }}" method="POST" class="d-flex flex-wrap gap-2 flex-grow-1">
                        @csrf @method('PUT')
                        <input type="text" name="name" class="form-control" style="max-width: 220px;" value="{{ $category->name }}" required aria-label="Name">
                        <input type="text" name="slug" class="form-control" style="max-width: 200px;" value="{{ $category->slug }}" aria-label="Slug">
                        <input type="text" name="description" class="form-control flex-grow-1" style="min-width: 200px; width: auto;" value="{{ $category->description }}" placeholder="Description" aria-label="Description">
                        <button class="btn btn-sm btn-outline-primary">Save</button>
                    </form>
                    <form action="{{ route('admin.blog.categories.destroy', $category) }}" method="POST" onsubmit="return confirm('Delete this category? Its posts are kept.')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Delete ({{ $category->posts_count }})</button>
                    </form>
                </div>
            @endforeach

            <h6 class="mt-4">Add a category</h6>
            <form action="{{ route('admin.blog.categories.store') }}" method="POST" class="d-flex flex-wrap gap-2">
                @csrf
                <input type="hidden" name="country_id" value="{{ $countryId }}">
                <input type="text" name="name" class="form-control" style="max-width: 220px;" placeholder="Name" required>
                <input type="text" name="slug" class="form-control" style="max-width: 200px;" placeholder="slug (optional)">
                <input type="text" name="description" class="form-control flex-grow-1" style="min-width: 200px; width: auto;" placeholder="Description (optional)">
                <button class="btn btn-primary">Add</button>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header"><h5 class="mb-0">Tags</h5></div>
        <div class="card-body d-flex flex-wrap gap-2">
            @forelse($tags as $tag)
                <form action="{{ route('admin.blog.tags.destroy', $tag) }}" method="POST" onsubmit="return confirm('Delete this tag?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-outline-secondary">{{ $tag->name }} ({{ $tag->posts_count }}) &times;</button>
                </form>
            @empty
                <p class="text-muted mb-0">No tags yet. Type them on a post and they appear here.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
