@extends('admin.layouts.app')

@section('title', 'New blog post')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0">New blog post</h4>
        <a href="{{ route('admin.blog.posts.index', ['country_id' => $countryId]) }}" class="btn btn-light">Back</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form action="{{ route('admin.blog.posts.store') }}" method="POST">
                @csrf
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="country_id">Country</label>
                        {{-- Categories depend on the country, so changing it reloads the form. --}}
                        <select name="country_id" id="country_id" class="form-select" onchange="window.location = '{{ route('admin.blog.posts.create') }}?country_id=' + this.value">
                            @foreach($countries as $c)
                                <option value="{{ $c->id }}" {{ $countryId === $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label" for="title">Title</label>
                        <input type="text" name="title" id="title" class="form-control" value="{{ old('title') }}" maxlength="200" required autofocus>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="slug">URL slug <span class="text-muted">(optional)</span></label>
                        <input type="text" name="slug" id="slug" class="form-control" value="{{ old('slug') }}" placeholder="made from the title">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="blog_category_id">Category</label>
                        <select name="blog_category_id" id="blog_category_id" class="form-select">
                            <option value="">None</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" {{ (string) old('blog_category_id') === (string) $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="blog_author_id">Author</label>
                        <select name="blog_author_id" id="blog_author_id" class="form-select">
                            <option value="">None</option>
                            @foreach($authors as $author)
                                <option value="{{ $author->id }}" {{ (string) old('blog_author_id', $authors->first()->id ?? '') === (string) $author->id ? 'selected' : '' }}>{{ $author->name }}</option>
                            @endforeach
                        </select>
                        @if($authors->isEmpty())
                            <div class="form-text"><a href="{{ route('admin.blog.authors.index') }}">Add an author</a> to show a byline.</div>
                        @endif
                    </div>
                </div>
                <button class="btn btn-primary mt-3">Create draft and add sections</button>
            </form>
        </div>
    </div>
</div>
@endsection
