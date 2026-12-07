<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogAuthor;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BlogAuthorController extends Controller
{
    public function index()
    {
        return view('admin.blog.authors', ['authors' => BlogAuthor::withCount('posts')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        BlogAuthor::create($this->validated($request));

        return back()->with(['alert_type' => 'success', 'alert_message' => 'Author added.']);
    }

    public function update(Request $request, BlogAuthor $author)
    {
        $author->update($this->validated($request, $author));

        return back()->with(['alert_type' => 'success', 'alert_message' => 'Author saved.']);
    }

    public function destroy(BlogAuthor $author)
    {
        $author->delete(); // posts stay, without a byline

        return back()->with(['alert_type' => 'success', 'alert_message' => 'Author deleted.']);
    }

    private function validated(Request $request, ?BlogAuthor $author = null): array
    {
        if (trim((string) $request->input('slug')) === '') {
            $request->merge(['slug' => Str::slug((string) $request->input('name'))]);
        }

        return $request->validate([
            'name' => 'required|string|max:100',
            'slug' => ['required', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', 'max:100',
                Rule::unique('blog_authors', 'slug')->ignore($author?->id)],
            'job_title' => 'nullable|string|max:150',
            'bio' => 'nullable|string|max:2000',
            'photo' => 'nullable|string|max:255',
            'url' => 'nullable|string|max:255',
        ]);
    }
}
