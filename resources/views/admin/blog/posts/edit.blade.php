@extends('admin.layouts.app')

@section('title', 'Edit post: ' . $post->title)

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h4 class="mb-0">{{ $post->title }}
            <span class="badge bg-{{ ['published' => 'success', 'scheduled' => 'info', 'draft' => 'secondary'][$post->state()] }}">{{ ucfirst($post->state()) }}</span>
            <small class="text-muted d-block mt-1">{{ $post->country->name }} &middot; /{{ $post->country->slug }}/blog/{{ $post->slug }}</small>
        </h4>
        <div>
            <a href="{{ $post->url() }}{{ $post->isLive() ? '' : '?preview=1' }}" target="_blank" class="btn btn-outline-secondary"><i class="mdi mdi-open-in-new"></i> {{ $post->isLive() ? 'View' : 'Preview' }}</a>
            <a href="{{ route('admin.blog.posts.index', ['country_id' => $post->country_id]) }}" class="btn btn-light">Back</a>
        </div>
    </div>

    <form action="{{ route('admin.blog.posts.update', $post) }}" method="POST" data-guard>
        @csrf @method('PUT')
        <div class="row">
            <div class="col-lg-8">
                <div class="card shadow-sm mb-4">
                    <div class="card-header"><h5 class="mb-0">Top of the article</h5></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label" for="title">Title</label>
                            <input type="text" name="title" id="title" class="form-control" value="{{ old('title', $post->title) }}" maxlength="200" required>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label" for="title_highlight">Part of the title to show in gold</label>
                                <input type="text" name="title_highlight" id="title_highlight" class="form-control" value="{{ old('title_highlight', $post->title_highlight) }}" placeholder="copy it exactly from the title">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="eyebrow">Small label above the title</label>
                                <input type="text" name="eyebrow" id="eyebrow" class="form-control" value="{{ old('eyebrow', $post->eyebrow) }}" placeholder="defaults to the category">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="lead">Intro paragraph</label>
                            <textarea name="lead" id="lead" class="form-control" rows="3">{{ old('lead', $post->lead) }}</textarea>
                            <div class="form-text">&lt;strong&gt;, &lt;em&gt; and &lt;a&gt; are allowed.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="excerpt">Excerpt <span class="text-muted">(shown on blog cards and in the feed)</span></label>
                            <textarea name="excerpt" id="excerpt" class="form-control" rows="2" maxlength="500">{{ old('excerpt', $post->excerpt) }}</textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Feature image <span class="text-muted">(16:9 works best, e.g. 1280×720)</span></label>
                            <div class="image-field d-flex flex-wrap gap-2 align-items-center">
                                <input type="text" name="feature_image" class="form-control image-url" value="{{ old('feature_image', $post->feature_image) }}" placeholder="https://... or upload">
                                <input type="file" accept="image/*" class="form-control image-upload" style="max-width: 280px;" data-url="{{ route('admin.cms.upload') }}">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="feature_image_alt">Image alt text</label>
                            <input type="text" name="feature_image_alt" id="feature_image_alt" class="form-control" value="{{ old('feature_image_alt', $post->feature_image_alt) }}">
                        </div>
                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label" for="cta_label">Main button label</label>
                                <input type="text" name="cta_label" id="cta_label" class="form-control" value="{{ old('cta_label', $post->cta_label) }}" placeholder="Book your session">
                            </div>
                            <div class="col-md-7">
                                <label class="form-label" for="cta_url">Main button URL</label>
                                <input type="text" name="cta_url" id="cta_url" class="form-control" value="{{ old('cta_url', $post->cta_url) }}">
                                <div class="form-text">Used under the title, in "On this page" and in the mobile bar.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm mb-4">
                    <div class="card-header"><h5 class="mb-0">Search and social (SEO)</h5></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label" for="meta_title">SEO title <span class="text-muted small" data-count-for="meta_title" data-limit="60"></span></label>
                            <input type="text" name="meta_title" id="meta_title" class="form-control" value="{{ old('meta_title', $post->meta_title) }}" placeholder="{{ $post->title }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="meta_description">SEO description <span class="text-muted small" data-count-for="meta_description" data-limit="160"></span></label>
                            <textarea name="meta_description" id="meta_description" class="form-control" rows="2">{{ old('meta_description', $post->meta_description) }}</textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="canonical_url">Canonical URL <span class="text-muted">(only if this article's main copy lives elsewhere)</span></label>
                            <input type="url" name="canonical_url" id="canonical_url" class="form-control" value="{{ old('canonical_url', $post->canonical_url) }}">
                        </div>
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" name="noindex" value="1" id="noindex" {{ old('noindex', $post->noindex) ? 'checked' : '' }}>
                            <label class="form-check-label" for="noindex">Hide from search engines</label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card shadow-sm mb-4">
                    <div class="card-header"><h5 class="mb-0">Publish</h5></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label" for="status">Status</label>
                            <select name="status" id="status" class="form-select">
                                <option value="draft" {{ old('status', $post->status) === 'draft' ? 'selected' : '' }}>Draft</option>
                                <option value="published" {{ old('status', $post->status) === 'published' ? 'selected' : '' }}>Published</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="published_at">Publish date ({{ config('app.timezone') }})</label>
                            <input type="datetime-local" name="published_at" id="published_at" class="form-control" value="{{ old('published_at', optional($post->published_at)->format('Y-m-d\TH:i')) }}">
                            <div class="form-text">Empty = now. A future time schedules the post.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="slug">URL slug</label>
                            <input type="text" name="slug" id="slug" class="form-control" value="{{ old('slug', $post->slug) }}" required>
                            <div class="form-text">Changing a published slug redirects the old link.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="blog_category_id">Category</label>
                            <select name="blog_category_id" id="blog_category_id" class="form-select">
                                <option value="">None</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" {{ (string) old('blog_category_id', $post->blog_category_id) === (string) $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="tags">Tags <span class="text-muted">(comma separated)</span></label>
                            <input type="text" name="tags" id="tags" class="form-control" value="{{ old('tags', $post->tags->pluck('name')->implode(', ')) }}">
                            @if($allTags->isNotEmpty())
                                <div class="form-text">Existing: {{ $allTags->take(30)->implode(', ') }}</div>
                            @endif
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="blog_author_id">Author</label>
                            <select name="blog_author_id" id="blog_author_id" class="form-select">
                                <option value="">None</option>
                                @foreach($authors as $author)
                                    <option value="{{ $author->id }}" {{ (string) old('blog_author_id', $post->blog_author_id) === (string) $author->id ? 'selected' : '' }}>{{ $author->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" name="show_toc" value="1" id="show_toc" {{ old('show_toc', $post->show_toc ?? true) ? 'checked' : '' }}>
                            <label class="form-check-label" for="show_toc">Show "On this page"</label>
                        </div>
                        <div class="form-check mb-3">
                            <input type="checkbox" class="form-check-input" name="allow_comments" value="1" id="allow_comments" {{ old('allow_comments', $post->allow_comments ?? true) ? 'checked' : '' }}>
                            <label class="form-check-label" for="allow_comments">Allow comments</label>
                        </div>
                        <button class="btn btn-primary w-100">Save post</button>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <div class="card shadow-sm mb-4" id="sections">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="mb-0">Sections <small class="text-muted">(drag <i class="mdi mdi-drag"></i> to reorder, saved automatically)</small></h5>
            <form action="{{ route('admin.blog.posts.sections.store', $post) }}" method="POST" class="d-flex gap-2">
                @csrf
                <select name="type" class="form-select form-select-sm" aria-label="Section type">
                    @foreach($types as $key => $type)
                        <option value="{{ $key }}">{{ $type['label'] }}</option>
                    @endforeach
                </select>
                <button class="btn btn-sm btn-primary text-nowrap">+ Add section</button>
            </form>
        </div>
        <div class="card-body">
            <div id="section-list" data-reorder-url="{{ route('admin.blog.posts.sections.reorder', $post) }}">
                @forelse($post->sections as $section)
                    @include('admin.cms.sections._card', [
                        'section' => $section,
                        'def' => $types[$section->type] ?? null,
                        'updateUrl' => route('admin.blog.sections.update', $section),
                        'destroyUrl' => route('admin.blog.sections.destroy', $section),
                        'ajax' => true,
                    ])
                @empty
                    <p class="text-muted mb-0">No sections yet. Pick a type above and click "Add section".</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    @include('admin.cms.partials.builder-scripts')
    <script>
        // Character counters for the SEO fields.
        document.querySelectorAll('[data-count-for]').forEach(function (label) {
            var input = document.getElementById(label.dataset.countFor);
            var update = function () {
                label.textContent = '(' + input.value.length + ' / about ' + label.dataset.limit + ' characters)';
            };
            input.addEventListener('input', update);
            update();
        });
    </script>
@endpush
