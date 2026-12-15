<?php

namespace App\Http\Controllers\Admin;

use App\Cms\Import\BlogImporter;
use App\Cms\Import\WordPressExport;
use App\Http\Controllers\Controller;
use App\Models\BlogAuthor;
use App\Models\Country;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Import blog posts from a WordPress export (Tools → Export → Posts).
 *
 * Step 1 uploads the file, step 2 shows what is in it and asks what to bring in,
 * step 3 imports and reports. The uploaded file waits in storage between steps 1
 * and 3 under a random name and is deleted when the import is done.
 */
class BlogImportController extends Controller
{
    private const DIR = 'blog-imports';

    public function create(Request $request)
    {
        $countries = Country::orderBy('sort_order')->orderBy('name')->get();
        abort_if($countries->isEmpty(), 404);

        return view('admin.blog.import.create', [
            'countries' => $countries,
            'countryId' => (int) ($request->query('country_id') ?: optional($countries->firstWhere('is_default', true) ?? $countries->first())->id),
            'uploadLimit' => ini_get('upload_max_filesize'),
        ]);
    }

    public function upload(Request $request)
    {
        $request->validate([
            'country_id' => 'required|exists:countries,id',
            'file' => 'required|file|max:102400',
        ], [
            'file.required' => 'Choose the WordPress export (.xml) to upload.',
            'file.uploaded' => 'The file did not upload. It is probably larger than the server limit (upload_max_filesize ' . ini_get('upload_max_filesize') . ' / post_max_size ' . ini_get('post_max_size') . ').',
            'file.max' => 'The file may be at most 100 MB.',
        ]);

        $file = $request->file('file');
        if (strtolower($file->getClientOriginalExtension()) !== 'xml') {
            return back()->withInput()->withErrors(['file' => 'Upload the .xml file that WordPress gives you under Tools → Export.']);
        }

        $this->purgeOld();
        $token = bin2hex(random_bytes(16));
        $file->storeAs(self::DIR, $token . '.xml', 'local');

        try {
            WordPressExport::parse($this->path($token));
        } catch (RuntimeException $e) {
            $this->forget($token);

            return back()->withInput()->withErrors(['file' => $e->getMessage()]);
        }

        return redirect()->route('admin.blog.import.preview', ['token' => $token, 'country_id' => $request->input('country_id')]);
    }

    public function preview(Request $request, string $token)
    {
        $country = Country::findOrFail((int) $request->query('country_id'));
        if (! $this->exists($token)) {
            return $this->expired();
        }

        $export = WordPressExport::parse($this->path($token));

        return view('admin.blog.import.preview', [
            'token' => $token,
            'country' => $country,
            'export' => $export,
            'rows' => app(BlogImporter::class)->plan($export, $country),
            'authors' => BlogAuthor::orderBy('name')->get(),
            'defaults' => BlogImporter::DEFAULTS,
        ]);
    }

    public function store(Request $request, string $token)
    {
        $data = $request->validate([
            'country_id' => 'required|exists:countries,id',
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
            'status' => 'required|in:keep,draft',
            'author' => ['required', function ($attribute, $value, $fail) {
                if (! in_array($value, ['match', 'none'], true) && ! BlogAuthor::whereKey((int) $value)->exists()) {
                    $fail('Choose an author from the list.');
                }
            }],
            'comments' => 'required|in:none,approved,all',
            'existing' => 'required|in:skip,update',
        ], [
            'ids.required' => 'Tick at least one post to import.',
            'ids.min' => 'Tick at least one post to import.',
        ]);

        if (! $this->exists($token)) {
            return $this->expired();
        }

        // Copying images makes this the one slow step.
        @set_time_limit(0);

        $report = app(BlogImporter::class)->import(
            WordPressExport::parse($this->path($token)),
            Country::findOrFail((int) $data['country_id']),
            $data['ids'],
            [
                'status' => $data['status'],
                'author' => $data['author'],
                'comments' => $data['comments'],
                'existing' => $data['existing'],
                'images' => $request->boolean('images'),
                'lead_image' => $request->boolean('lead_image'),
            ],
            optional($request->user())->id
        );

        $this->forget($token);

        return redirect()->route('admin.blog.import.result')
            ->with('import_report', $report + ['country_id' => (int) $data['country_id']]);
    }

    public function result(Request $request)
    {
        $report = $request->session()->get('import_report');
        if (! $report) {
            return redirect()->route('admin.blog.import.create');
        }

        return view('admin.blog.import.result', ['report' => $report, 'country' => Country::find($report['country_id'])]);
    }

    private function expired()
    {
        return redirect()->route('admin.blog.import.create')
            ->with(['alert_type' => 'warning', 'alert_message' => 'That upload is no longer available. Please upload the file again.']);
    }

    private function path(string $token): string
    {
        return Storage::disk('local')->path(self::DIR . '/' . $token . '.xml');
    }

    private function exists(string $token): bool
    {
        return Storage::disk('local')->exists(self::DIR . '/' . $token . '.xml');
    }

    private function forget(string $token): void
    {
        Storage::disk('local')->delete(self::DIR . '/' . $token . '.xml');
    }

    /** Uploads that were never imported are removed after a day. */
    private function purgeOld(): void
    {
        $disk = Storage::disk('local');
        foreach ($disk->files(self::DIR) as $file) {
            if ($disk->lastModified($file) < now()->subDay()->getTimestamp()) {
                $disk->delete($file);
            }
        }
    }
}
