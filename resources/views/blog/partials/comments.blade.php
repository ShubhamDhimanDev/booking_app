{{-- Reader comments are untrusted: everything here is escaped. --}}
@if($post->allow_comments || $comments->isNotEmpty())
    <section class="bl-section" id="comments" aria-labelledby="h-comments">
        <h2 id="h-comments">Comments @if($comments->isNotEmpty())({{ $comments->sum(fn ($c) => 1 + $c->replies->count()) }})@endif</h2>

        @foreach($comments as $comment)
            <div class="bl-comment">
                <p class="bl-meta"><b>{{ $comment->name }}</b><time datetime="{{ $comment->created_at->toDateString() }}">{{ $comment->created_at->format('j M Y') }}</time></p>
                <p class="bl-body">{!! nl2br(e($comment->body)) !!}</p>
                @foreach($comment->replies as $reply)
                    <div class="bl-comment reply">
                        <p class="bl-meta"><b>{{ $reply->name }}</b>@if($reply->is_staff)<span class="bl-badge">Author</span>@endif<time datetime="{{ $reply->created_at->toDateString() }}">{{ $reply->created_at->format('j M Y') }}</time></p>
                        <p class="bl-body">{!! nl2br(e($reply->body)) !!}</p>
                    </div>
                @endforeach
            </div>
        @endforeach

        @if($post->allow_comments)
            <h3>Leave a comment</h3>
            @if(session('comment_success'))
                <div class="bl-success" role="status">{{ session('comment_success') }}</div>
            @elseif($post->isLive())
                <p class="bl-muted">Your email is not published. Comments appear after approval.</p>
                <form method="POST" action="{{ route('blog.comment', [$country->slug, $post->slug]) }}" class="bl-form">
                    @csrf
                    <div>
                        <label for="c-name">Name</label>
                        <input id="c-name" name="name" value="{{ old('name') }}" maxlength="100" required autocomplete="name">
                        @error('name')<div class="bl-error">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label for="c-email">Email</label>
                        <input id="c-email" type="email" name="email" value="{{ old('email') }}" maxlength="255" required autocomplete="email">
                        @error('email')<div class="bl-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="bl-hp" aria-hidden="true">
                        <label for="c-website">Website</label>
                        <input id="c-website" name="website" tabindex="-1" autocomplete="off">
                    </div>
                    <div class="full">
                        <label for="c-body">Comment</label>
                        <textarea id="c-body" name="body" rows="5" maxlength="3000" required>{{ old('body') }}</textarea>
                        @error('body')<div class="bl-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="full"><button class="bl-btn bl-btn-gold" type="submit">Post comment</button></div>
                </form>
            @else
                <p class="bl-muted">The comment form appears once the post is published.</p>
            @endif
        @endif
    </section>
@endif
