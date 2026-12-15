@extends('admin.layouts.app')

@section('title', 'Import from WordPress')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0">Import posts from WordPress</h4>
        <a href="{{ route('admin.blog.posts.index') }}" class="btn btn-light">Back to posts</a>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-body">
                    <form action="{{ route('admin.blog.import.upload') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label" for="country_id">Import into</label>
                            <select name="country_id" id="country_id" class="form-select">
                                @foreach($countries as $c)
                                    <option value="{{ $c->id }}" {{ (string) old('country_id', $countryId) === (string) $c->id ? 'selected' : '' }}>{{ $c->name }} (/{{ $c->slug }}/blog)</option>
                                @endforeach
                            </select>
                            <div class="form-text">Posts, categories and tags are added to this country's blog.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="file">WordPress export file (.xml)</label>
                            <input type="file" name="file" id="file" class="form-control" accept=".xml,text/xml,application/xml" required>
                            <div class="form-text">Your server accepts files up to {{ $uploadLimit }}.</div>
                        </div>
                        <button class="btn btn-primary">Upload and review</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h5>How to get the file</h5>
                    <ol class="mb-3">
                        <li>In WordPress open <strong>Tools → Export</strong>.</li>
                        <li>Choose <strong>Posts</strong> (or All content) and click <strong>Download Export File</strong>.</li>
                        <li>Upload that .xml file here. Nothing is imported until you have reviewed it.</li>
                    </ol>
                    <h5>What comes across</h5>
                    <ul class="mb-0">
                        <li>Title, address (slug), publish date and status, excerpt, SEO title and description</li>
                        <li>Categories, tags and author</li>
                        <li>The text, split into sections at each heading; images, YouTube/Vimeo links and buttons become their own sections</li>
                        <li>Images, copied into the media library</li>
                        <li>Links between the imported posts, pointed at their new addresses</li>
                        <li>Comments (your choice; spam is never imported)</li>
                    </ul>
                    <p class="text-muted small mt-3 mb-0">Pages and menus are left out, and old theme or page-builder styling is dropped so posts use this blog's design.</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
