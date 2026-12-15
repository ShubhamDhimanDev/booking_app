<?php

namespace App\Cms\Import;

use App\Cms\BlogSectionTypes;
use App\Http\Controllers\BlogController;
use App\Models\BlogAuthor;
use App\Models\BlogCategory;
use App\Models\BlogComment;
use App\Models\BlogPost;
use App\Models\Country;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Writes the posts of a parsed WordPress export into one country's blog.
 *
 * A post counts as "already there" when the same slug exists in that country,
 * so running the same file twice never creates duplicates.
 */
class BlogImporter
{
    public const DEFAULTS = [
        'status' => 'keep',        // keep | draft: keep WordPress' publish state, or bring everything in as drafts
        'author' => 'match',       // match | none | <blog author id>
        'comments' => 'approved',  // none | approved | all (approved + waiting for approval); spam is never imported
        'images' => true,          // copy images from the old site into the media library
        'lead_image' => true,      // posts without a featured image: use the first image before the first heading
        'existing' => 'skip',      // skip | update: what to do with a post whose slug is already used
    ];

    /** @var array<string, int|null> */
    private array $authorIds = [];

    public function __construct(private ImageImporter $images)
    {
    }

    /**
     * One row per post, in file order, for the preview screen and as the import's slug plan.
     *
     * @return array<int, array<string, mixed>>
     */
    public function plan(WordPressExport $export, Country $country): array
    {
        $taken = BlogPost::where('country_id', $country->id)->pluck('id', 'slug');
        $used = [];
        $rows = [];

        foreach ($export->posts as $post) {
            $slug = $this->slugFor($post);
            for ($i = 2; isset($used[$slug]); $i++) {
                $slug = Str::limit($this->slugFor($post), 94, '') . '-' . $i;
            }
            $used[$slug] = true;

            $converted = WordPressContent::convert($post['content']);
            $counts = ['approved' => 0, 'pending' => 0, 'spam' => 0, 'links' => 0];
            foreach ($post['comments'] as $comment) {
                if (! in_array($comment['type'], ['comment', ''], true)) {
                    $counts['links']++;
                } elseif ($comment['approved'] === '1') {
                    $counts['approved']++;
                } elseif ($comment['approved'] === '0') {
                    $counts['pending']++;
                } elseif ($comment['approved'] === 'spam') {
                    $counts['spam']++;
                }
            }

            $rows[] = [
                'id' => $post['id'],
                'title' => $this->title($post),
                'slug' => $slug,
                'wp_status' => $post['status'],
                'state' => $this->state($post),
                'date' => $this->date($post['date_gmt'] ?? null, $post['date'] ?? null),
                'exists' => isset($taken[$slug]),
                'sections' => count($converted['sections']),
                'comments' => $counts,
                'category' => $this->category($post)['name'] ?? null,
                'tags' => count($this->tags($post)),
            ];
        }

        return $rows;
    }

    /**
     * @param  array<int, int>  $ids  WordPress post ids to import
     * @return array<string, mixed>  report for the result screen
     */
    public function import(WordPressExport $export, Country $country, array $ids, array $options, ?int $userId): array
    {
        $o = array_replace(self::DEFAULTS, $options);
        $ids = array_map('intval', $ids);
        $this->authorIds = [];

        $rows = collect($this->plan($export, $country))->keyBy('id');
        $images = $o['images'] ? $this->images->for($export->host(), $userId) : null;
        $links = $this->linkMap($export, $country, $rows, $ids);
        $host = $export->host();

        $mapUrl = function (string $url, string $kind) use ($images, $links, $host, $export) {
            if ($kind === 'image') {
                $url = str_starts_with($url, '//') ? (parse_url($export->siteUrl, PHP_URL_SCHEME) ?: 'https') . ':' . $url : $url;

                return $images?->import($url) ?? $url;
            }

            return $this->rewriteLink($url, $host, $links);
        };

        $report = ['posts' => [], 'imported' => 0, 'updated' => 0, 'skipped' => 0, 'failed' => 0, 'comments' => 0, 'images' => 0, 'failed_images' => []];

        foreach ($export->posts as $post) {
            if (! in_array($post['id'], $ids, true)) {
                continue;
            }
            $row = $rows[$post['id']];

            try {
                $result = DB::transaction(fn () => $this->importPost($post, $row, $export, $country, $o, $mapUrl));
            } catch (Throwable $e) {
                $report['failed']++;
                $report['posts'][] = ['title' => $row['title'], 'action' => 'failed', 'note' => Str::limit($e->getMessage(), 200), 'post' => null];
                continue;
            }

            $report[$result['action']]++;
            $report['comments'] += $result['comments'];
            $report['posts'][] = ['title' => $row['title'], 'action' => $result['action'], 'note' => $result['note'], 'post' => $result['post']];
        }

        if ($images) {
            $report['images'] = $images->copied;
            $report['failed_images'] = $images->failed;
        }

        return $report;
    }

    // ---- one post ---------------------------------------------------------------------------

    private function importPost(array $post, array $row, WordPressExport $export, Country $country, array $o, callable $mapUrl): array
    {
        $existing = BlogPost::where('country_id', $country->id)->where('slug', $row['slug'])->first();
        if ($existing && $o['existing'] !== 'update') {
            return ['action' => 'skipped', 'note' => 'Already exists', 'comments' => 0, 'post' => $existing->id];
        }

        $converted = WordPressContent::convert($post['content'], $mapUrl, $o['lead_image'] && ! $post['thumbnail']);

        $feature = $post['thumbnail'] ? $mapUrl($post['thumbnail'], 'image') : ($converted['lead_image']['src'] ?? null);
        $category = $this->category($post);
        $meta = $this->seo($post, $export);

        $fields = [
            'title' => $row['title'],
            'excerpt' => $this->excerpt($post, $meta, $converted['sections']),
            'feature_image' => $feature ? Str::limit($feature, 2048, '') : null,
            'feature_image_alt' => $post['thumbnail'] ? null : Str::limit((string) ($converted['lead_image']['alt'] ?? ''), 255, ''),
            'meta_title' => $meta['title'],
            'meta_description' => $meta['description'],
            'canonical_url' => $meta['canonical'],
            'noindex' => $meta['noindex'],
            'blog_category_id' => $category ? BlogCategory::firstOrCreate(
                ['country_id' => $country->id, 'slug' => $category['slug']],
                ['name' => $category['name']]
            )->id : null,
            'blog_author_id' => $this->authorId($post['author'], $export, $o['author']),
        ];

        if ($existing) {
            $model = $existing;
            $model->update($fields);
            $model->sections()->delete();
            $action = 'updated';
        } else {
            $public = $o['status'] === 'keep' && in_array($post['status'], ['publish', 'future'], true);
            $dated = in_array($post['status'], ['publish', 'future'], true);

            $model = BlogPost::create($fields + [
                'country_id' => $country->id,
                'slug' => $row['slug'],
                'status' => $public ? 'published' : 'draft',
                'published_at' => $dated ? $row['date'] : null,
                'content_updated_at' => $public ? $this->date($post['modified_gmt'] ?? null, $post['modified'] ?? null) : null,
            ]);
            $action = 'imported';
        }

        foreach ($converted['sections'] as $i => $section) {
            $model->sections()->create([
                'type' => $section['type'],
                'content' => BlogSectionTypes::clean($section['type'], $section['content']),
                'sort_order' => $i,
                'is_visible' => true,
            ]);
        }

        $model->syncTagNames(collect($this->tags($post))->map(fn ($t) => trim(preg_replace('~[\s,]+~u', ' ', $t)))->implode(','));

        $comments = $this->importComments($model, $post['comments'], $export, $o['comments']);

        $note = count($converted['sections']) . ' sections' . ($comments ? ', ' . $comments . ' comments' : '');

        return ['action' => $action, 'note' => $note, 'comments' => $comments, 'post' => $model->id];
    }

    private function importComments(BlogPost $post, array $comments, WordPressExport $export, string $mode): int
    {
        if ($mode === 'none') {
            return 0;
        }
        $staff = collect($export->authors)->pluck('id')->filter()->all();
        $ids = [];
        $count = 0;

        usort($comments, fn ($a, $b) => $a['id'] <=> $b['id']);

        foreach ($comments as $c) {
            $wanted = $c['approved'] === '1' || ($mode === 'all' && $c['approved'] === '0');
            if (! in_array($c['type'], ['comment', ''], true) || ! $wanted) {
                continue;
            }

            $body = trim(html_entity_decode(strip_tags($c['content']), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $name = Str::limit(trim(html_entity_decode(strip_tags($c['author']), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?: 'Anonymous', 100, '');
            if ($body === '') {
                continue;
            }
            $body = Str::limit($body, 3000, '');

            $at = $this->date($c['date_gmt'], null) ?? now();
            if (BlogComment::where('blog_post_id', $post->id)->where('name', $name)->where('body', $body)->exists()) {
                continue;
            }

            $links = preg_match_all('~(https?://|www\.)~i', $body . ' ' . $name);
            $created = BlogComment::create([
                'blog_post_id' => $post->id,
                'parent_id' => $ids[$c['parent']] ?? null,
                'name' => $name,
                'email' => $c['email'] !== '' ? Str::limit($c['email'], 255, '') : null,
                'body' => $body,
                'status' => $c['approved'] === '1' ? 'approved' : ($links > BlogController::MAX_COMMENT_LINKS ? 'spam' : 'pending'),
                'is_staff' => $c['user_id'] > 0 && in_array($c['user_id'], $staff, true),
                'ip' => filter_var($c['ip'], FILTER_VALIDATE_IP) ? $c['ip'] : null,
                'created_at' => $at,
                'updated_at' => $at,
            ]);
            $ids[$c['id']] = $created->id;
            $count++;
        }

        return $count;
    }

    // ---- field helpers ----------------------------------------------------------------------

    private function title(array $post): string
    {
        $title = trim(html_entity_decode(strip_tags($post['title']), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return Str::limit($title !== '' ? $title : 'Untitled post', 200, '');
    }

    private function slugFor(array $post): string
    {
        $slug = strtolower(rawurldecode($post['slug']));
        if (! preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug)) {
            $slug = Str::slug($slug) ?: Str::slug($this->title($post)) ?: 'post';
        }

        return trim(Str::limit($slug, 100, ''), '-') ?: 'post';
    }

    private function state(array $post): string
    {
        if (! in_array($post['status'], ['publish', 'future'], true)) {
            return 'draft';
        }
        $date = $this->date($post['date_gmt'] ?? null, $post['date'] ?? null);

        return $post['status'] === 'future' || ($date && $date->isFuture()) ? 'scheduled' : 'published';
    }

    /** WordPress stores UTC (post_date_gmt) and site time (post_date); drafts often have no GMT date. */
    private function date(?string $gmt, ?string $local): ?Carbon
    {
        foreach ([[$gmt, 'UTC'], [$local, config('app.timezone')]] as [$value, $zone]) {
            if ($value && ! str_starts_with($value, '0000')) {
                try {
                    return Carbon::createFromFormat('Y-m-d H:i:s', $value, $zone)->setTimezone(config('app.timezone'));
                } catch (Throwable) {
                    continue;
                }
            }
        }

        return null;
    }

    /** @return array{name: string, slug: string}|null */
    private function category(array $post): ?array
    {
        foreach ($post['categories'] as $term) {
            if ($term['domain'] === 'category' && $term['slug'] !== 'uncategorized') {
                $slug = Str::slug($term['slug']) ?: Str::slug($term['name']) ?: 'category-' . substr(md5($term['name']), 0, 8);

                return ['name' => Str::limit($term['name'], 255, ''), 'slug' => Str::limit($slug, 255, '')];
            }
        }

        return null;
    }

    /** @return string[] */
    private function tags(array $post): array
    {
        return collect($post['categories'])->where('domain', 'post_tag')->pluck('name')->unique()->values()->all();
    }

    /** Page title / description / canonical / noindex from Rank Math or Yoast (template placeholders are dropped). */
    private function seo(array $post, WordPressExport $export): array
    {
        $m = $post['meta'];
        $text = function (?string $value, int $limit) {
            $value = trim(html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            // "%title% %sep% %sitename%" / "%%title%%" are templates, not text.
            if ($value === '' || preg_match('~%{1,2}[a-z_]+%{1,2}~i', $value)) {
                return null;
            }

            return Str::limit(preg_replace('~\s+~u', ' ', $value), $limit, '');
        };

        $canonical = trim((string) ($m['rank_math_canonical_url'] ?? $m['_yoast_wpseo_canonical'] ?? ''));
        // A canonical on the old site pointed at the old URL of this very post: the new URL replaces it.
        if (! filter_var($canonical, FILTER_VALIDATE_URL) || WordPressExport::hostOf($canonical) === $export->host()) {
            $canonical = null;
        }

        return [
            'title' => $text($m['rank_math_title'] ?? $m['_yoast_wpseo_title'] ?? null, 255),
            'description' => $text($m['rank_math_description'] ?? $m['_yoast_wpseo_metadesc'] ?? null, 1000),
            'canonical' => $canonical ? Str::limit($canonical, 2048, '') : null,
            'noindex' => str_contains((string) ($m['rank_math_robots'] ?? ''), 'noindex') || ($m['_yoast_wpseo_meta-robots-noindex'] ?? '') === '1',
        ];
    }

    /** WordPress excerpt, else the SEO description, else the start of the first text. */
    private function excerpt(array $post, array $meta, array $sections): ?string
    {
        $excerpt = trim(html_entity_decode(strip_tags($post['excerpt']), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($excerpt !== '') {
            return Str::limit($excerpt, 500, '');
        }
        if ($meta['description']) {
            return Str::limit($meta['description'], 500, '');
        }

        foreach ($sections as $section) {
            if ($section['type'] !== 'rich_text') {
                continue;
            }
            $text = trim(preg_replace('~\s+~u', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', $section['content']['body'])), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
            if ($text !== '') {
                return mb_strlen($text) <= 200 ? $text : rtrim(preg_replace('~\s+\S*$~u', '', mb_substr($text, 0, 200)), " ,;:-") . '…';
            }
        }

        return null;
    }

    private function authorId(string $login, WordPressExport $export, $mode): ?int
    {
        if ($mode === 'none' || $login === '') {
            return null;
        }
        if (is_numeric($mode)) {
            return BlogAuthor::whereKey((int) $mode)->value('id');
        }

        return $this->authorIds[$login] ??= $this->matchAuthor($export->authors[$login]['name'] ?? $login);
    }

    /** Find the author by name, or add one. */
    private function matchAuthor(string $name): int
    {
        $name = Str::limit($name, 100, '');
        $slug = Str::slug($name) ?: 'author';

        $found = BlogAuthor::where('slug', $slug)->orWhereRaw('lower(name) = ?', [mb_strtolower($name)])->first();
        if ($found) {
            return $found->id;
        }

        $base = $slug;
        for ($i = 2; BlogAuthor::where('slug', $slug)->exists(); $i++) {
            $slug = $base . '-' . $i;
        }

        return BlogAuthor::create(['name' => $name, 'slug' => $slug])->id;
    }

    // ---- links between imported posts ---------------------------------------------------------

    /** Old WordPress post address (host + path) => its new path, for posts that will exist after the import. */
    private function linkMap(WordPressExport $export, Country $country, $rows, array $ids): array
    {
        $map = [];
        foreach ($export->posts as $post) {
            $row = $rows[$post['id']];
            if (! in_array($post['id'], $ids, true) && ! $row['exists']) {
                continue;
            }
            $path = rtrim((string) parse_url($post['link'], PHP_URL_PATH), '/');
            if ($path === '' || WordPressExport::hostOf($post['link']) !== $export->host()) {
                continue;
            }
            $map[$export->host() . $path] = parse_url($country->url('blog/' . $row['slug']), PHP_URL_PATH);
        }

        return $map;
    }

    private function rewriteLink(string $url, string $host, array $map): string
    {
        $parts = parse_url($url);
        if (! $parts || empty($parts['host']) || WordPressExport::hostOf($url) !== $host) {
            return $url;
        }
        $key = $host . rtrim($parts['path'] ?? '', '/');
        if (! isset($map[$key])) {
            return $url;
        }

        return $map[$key] . (isset($parts['query']) ? '?' . $parts['query'] : '') . (isset($parts['fragment']) ? '#' . $parts['fragment'] : '');
    }
}
