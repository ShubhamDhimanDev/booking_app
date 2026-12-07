<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogComment;
use Illuminate\Http\Request;

class BlogCommentController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->query('status'), BlogComment::STATUSES, true) ? $request->query('status') : 'pending';

        return view('admin.blog.comments', [
            'status' => $status,
            'counts' => BlogComment::where('is_staff', false)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'comments' => BlogComment::with(['post.country', 'replies'])
                ->where('status', $status)->where('is_staff', false)
                ->latest()->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function update(Request $request, BlogComment $comment)
    {
        $data = $request->validate(['status' => 'required|in:' . implode(',', BlogComment::STATUSES)]);
        $comment->update($data);

        return back()->with(['alert_type' => 'success', 'alert_message' => 'Comment marked ' . $data['status'] . '.']);
    }

    /** Reply as the site. Replying also approves the comment being answered. */
    public function reply(Request $request, BlogComment $comment)
    {
        abort_if($comment->parent_id, 404); // one level of replies
        $data = $request->validate(['body' => 'required|string|max:3000']);

        $comment->update(['status' => 'approved']);
        BlogComment::create([
            'blog_post_id' => $comment->blog_post_id,
            'parent_id' => $comment->id,
            'name' => optional($comment->post->author)->name ?: config('app.name'),
            'body' => $data['body'],
            'status' => 'approved',
            'is_staff' => true,
        ]);

        return back()->with(['alert_type' => 'success', 'alert_message' => 'Reply published.']);
    }

    public function destroy(BlogComment $comment)
    {
        $comment->delete();

        return back()->with(['alert_type' => 'success', 'alert_message' => 'Comment deleted.']);
    }
}
