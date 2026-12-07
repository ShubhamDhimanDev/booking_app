<?php

namespace App\Http\Controllers\Admin;

use App\Cms\BlogSectionTypes;
use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\BlogPostSection;
use Illuminate\Http\Request;

class BlogSectionController extends Controller
{
    public function store(Request $request, BlogPost $post)
    {
        $request->validate(['type' => 'required|in:' . implode(',', BlogSectionTypes::keys())]);

        $section = $post->sections()->create([
            'type' => $request->input('type'),
            'content' => BlogSectionTypes::clean($request->input('type'), []),
            'sort_order' => (int) $post->sections()->max('sort_order') + 1,
            'is_visible' => true,
        ]);

        return redirect()->route('admin.blog.posts.edit', $post)
            ->withFragment('section-' . $section->id)
            ->with(['alert_type' => 'success', 'alert_message' => 'Section added.', 'open_section' => $section->id]);
    }

    public function update(Request $request, BlogPostSection $blogSection)
    {
        $blogSection->fill([
            'content' => BlogSectionTypes::clean($blogSection->type, (array) $request->input('content', [])),
            'is_visible' => $request->boolean('is_visible'),
        ]);
        $changed = $blogSection->isDirty();
        $blogSection->save();
        if ($changed) {
            $blogSection->post->touchContent();
        }

        // The builder saves in the background so other unsaved sections are not lost.
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'visible' => $blogSection->is_visible]);
        }

        return redirect()->route('admin.blog.posts.edit', $blogSection->blog_post_id)
            ->withFragment('section-' . $blogSection->id)
            ->with(['alert_type' => 'success', 'alert_message' => 'Section saved.', 'open_section' => $blogSection->id]);
    }

    public function destroy(BlogPostSection $blogSection)
    {
        $post = $blogSection->post;
        $blogSection->delete();
        $post->touchContent();

        return redirect()->route('admin.blog.posts.edit', $post)->withFragment('sections')->with(['alert_type' => 'success', 'alert_message' => 'Section deleted.']);
    }

    /** Drag-and-drop persistence: body = { order: [sectionId, ...] }. */
    public function reorder(Request $request, BlogPost $post)
    {
        $ids = array_map('intval', (array) $request->input('order', []));
        $owned = $post->sections()->pluck('id')->all();

        foreach (array_values(array_filter($ids, fn ($id) => in_array($id, $owned, true))) as $position => $id) {
            BlogPostSection::where('id', $id)->update(['sort_order' => $position]);
        }
        $post->touchContent();

        return response()->json(['ok' => true]);
    }
}
