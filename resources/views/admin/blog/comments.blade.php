@extends('admin.layouts.app')

@section('title', 'Blog comments')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0">Blog comments</h4>
        <a href="{{ route('admin.blog.posts.index') }}" class="btn btn-light">Back to posts</a>
    </div>

    <ul class="nav nav-pills mb-3">
        @foreach(['pending' => 'Pending', 'approved' => 'Approved', 'spam' => 'Spam'] as $key => $label)
            <li class="nav-item"><a class="nav-link {{ $status === $key ? 'active' : '' }}" href="{{ route('admin.blog.comments.index', ['status' => $key]) }}">{{ $label }} ({{ $counts[$key] ?? 0 }})</a></li>
        @endforeach
    </ul>

    @forelse($comments as $comment)
        <div class="card shadow-sm mb-3">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                    <div><strong>{{ $comment->name }}</strong> <span class="text-muted">{{ $comment->email }} &middot; {{ $comment->created_at->format('d M Y, H:i') }}</span></div>
                    <a href="{{ $comment->post->url() }}{{ $comment->post->isLive() ? '' : '?preview=1' }}" target="_blank">{{ $comment->post->title }}</a>
                </div>
                <p class="mb-3" style="white-space: pre-wrap;">{{ $comment->body }}</p>

                @foreach($comment->replies as $reply)
                    <div class="border-start ps-3 mb-2">
                        <strong>{{ $reply->name }}</strong> <span class="text-muted small">replied {{ $reply->created_at->format('d M Y') }}</span>
                        <div style="white-space: pre-wrap;">{{ $reply->body }}</div>
                        <form action="{{ route('admin.blog.comments.destroy', $reply) }}" method="POST" onsubmit="return confirm('Delete this reply?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-link btn-sm text-danger p-0">Delete reply</button>
                        </form>
                    </div>
                @endforeach

                <div class="d-flex flex-wrap gap-2">
                    @foreach(['approved' => ['Approve', 'success'], 'pending' => ['Unapprove', 'secondary'], 'spam' => ['Spam', 'warning']] as $to => [$label, $color])
                        @if($to !== $status)
                            <form action="{{ route('admin.blog.comments.update', $comment) }}" method="POST">
                                @csrf @method('PUT')
                                <input type="hidden" name="status" value="{{ $to }}">
                                <button class="btn btn-sm btn-outline-{{ $color }}">{{ $label }}</button>
                            </form>
                        @endif
                    @endforeach
                    <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#reply-{{ $comment->id }}">Reply</button>
                    <form action="{{ route('admin.blog.comments.destroy', $comment) }}" method="POST" onsubmit="return confirm('Delete this comment?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                </div>

                <div class="collapse mt-3" id="reply-{{ $comment->id }}">
                    <form action="{{ route('admin.blog.comments.reply', $comment) }}" method="POST">
                        @csrf
                        <textarea name="body" class="form-control mb-2" rows="3" maxlength="3000" required placeholder="Your reply is published right away{{ $status === 'approved' ? '' : ' and approves this comment' }}."></textarea>
                        <button class="btn btn-primary btn-sm">Publish reply</button>
                    </form>
                </div>
            </div>
        </div>
    @empty
        <p class="text-muted">Nothing here.</p>
    @endforelse

    <div>{{ $comments->links() }}</div>
</div>
@endsection
