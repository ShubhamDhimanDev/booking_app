<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use App\Models\BlogTag;
use App\Models\Country;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Categories and tags, both scoped to a country. */
class BlogTaxonomyController extends Controller
{
    public function index(Request $request)
    {
        $countries = Country::orderBy('sort_order')->orderBy('name')->get();
        $countryId = $request->query('country_id') ?: optional($countries->firstWhere('is_default', true) ?? $countries->first())->id;

        return view('admin.blog.taxonomy', [
            'countries' => $countries,
            'countryId' => $countryId,
            'categories' => BlogCategory::where('country_id', $countryId)->withCount('posts')->orderBy('name')->get(),
            'tags' => BlogTag::where('country_id', $countryId)->withCount('posts')->orderBy('name')->get(),
        ]);
    }

    public function storeCategory(Request $request)
    {
        $request->validate(['country_id' => 'required|exists:countries,id']);
        $countryId = (int) $request->input('country_id');
        BlogCategory::create($this->categoryData($request, $countryId) + ['country_id' => $countryId]);

        return back()->with(['alert_type' => 'success', 'alert_message' => 'Category added.']);
    }

    public function updateCategory(Request $request, BlogCategory $category)
    {
        $category->update($this->categoryData($request, $category->country_id, $category));

        return back()->with(['alert_type' => 'success', 'alert_message' => 'Category saved.']);
    }

    public function destroyCategory(BlogCategory $category)
    {
        $category->delete(); // posts stay, uncategorised

        return back()->with(['alert_type' => 'success', 'alert_message' => 'Category deleted.']);
    }

    public function destroyTag(BlogTag $tag)
    {
        $tag->delete();

        return back()->with(['alert_type' => 'success', 'alert_message' => 'Tag deleted.']);
    }

    private function categoryData(Request $request, int $countryId, ?BlogCategory $category = null): array
    {
        if (trim((string) $request->input('slug')) === '') {
            $request->merge(['slug' => Str::slug((string) $request->input('name'))]);
        }

        return $request->validate([
            'name' => 'required|string|max:100',
            'slug' => ['required', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', 'max:100',
                Rule::unique('blog_categories', 'slug')->where('country_id', $countryId)->ignore($category?->id)],
            'description' => 'nullable|string|max:500',
        ]);
    }
}
