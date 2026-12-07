@extends('admin.layouts.app')

@section('title', 'Blog authors')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0">Authors</h4>
        <a href="{{ route('admin.blog.posts.index') }}" class="btn btn-light">Back to posts</a>
    </div>

    {{-- The extra empty author is the "add" form. --}}
    @foreach($authors->concat([new \App\Models\BlogAuthor()]) as $author)
        <div class="card shadow-sm mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">{{ $author->exists ? $author->name : 'Add an author' }}</h5>
                @if($author->exists)
                    <form action="{{ route('admin.blog.authors.destroy', $author) }}" method="POST" onsubmit="return confirm('Delete this author? Their posts are kept without a byline.')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Delete ({{ $author->posts_count }} posts)</button>
                    </form>
                @endif
            </div>
            <div class="card-body">
                <form action="{{ $author->exists ? route('admin.blog.authors.update', $author) : route('admin.blog.authors.store') }}" method="POST">
                    @csrf
                    @if($author->exists) @method('PUT') @endif
                    <div class="row g-3">
                        <div class="col-md-4"><label class="form-label">Name</label><input type="text" name="name" class="form-control" value="{{ $author->name }}" required></div>
                        <div class="col-md-4"><label class="form-label">Slug</label><input type="text" name="slug" class="form-control" value="{{ $author->slug }}" placeholder="made from the name"></div>
                        <div class="col-md-4"><label class="form-label">Job title</label><input type="text" name="job_title" class="form-control" value="{{ $author->job_title }}"></div>
                        <div class="col-12"><label class="form-label">Bio</label><textarea name="bio" class="form-control" rows="3">{{ $author->bio }}</textarea></div>
                        <div class="col-md-6">
                            <label class="form-label">Photo</label>
                            <div class="image-field d-flex flex-wrap gap-2">
                                <input type="text" name="photo" class="form-control image-url" value="{{ $author->photo }}" placeholder="https://... or upload">
                                <input type="file" accept="image/*" class="form-control image-upload" data-url="{{ route('admin.cms.upload') }}">
                            </div>
                        </div>
                        <div class="col-md-6"><label class="form-label">"About" page URL</label><input type="text" name="url" class="form-control" value="{{ $author->url }}"></div>
                    </div>
                    <button class="btn btn-primary mt-3">{{ $author->exists ? 'Save author' : 'Add author' }}</button>
                </form>
            </div>
        </div>
    @endforeach
</div>
@endsection

@push('scripts')
    @include('admin.cms.partials.builder-scripts')
@endpush
