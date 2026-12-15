<?php

namespace App\Cms\Import;

use DOMElement;
use DOMDocument;
use Illuminate\Support\Str;
use RuntimeException;
use XMLReader;

/**
 * Reads a WordPress export (WXR .xml file) into plain arrays.
 *
 * The file is streamed item by item, so large exports do not need to fit in
 * memory as one XML tree, and external entities / DTDs are never loaded.
 * Only what the blog importer needs is kept (post fields, a few SEO meta
 * keys, comments); the rest of a post's meta (page-builder data and so on)
 * is dropped as it is read.
 */
class WordPressExport
{
    /** Post meta kept from the export (first one wins when a key repeats). */
    private const META_KEYS = [
        '_thumbnail_id',
        'rank_math_title', 'rank_math_description', 'rank_math_canonical_url', 'rank_math_robots',
        '_yoast_wpseo_title', '_yoast_wpseo_metadesc', '_yoast_wpseo_canonical', '_yoast_wpseo_meta-robots-noindex',
    ];

    /** Statuses of a WordPress post that are worth importing. */
    private const IMPORTABLE = ['publish', 'future', 'draft', 'pending', 'private'];

    public string $siteUrl = '';

    private bool $looksValid = false;

    /** @var array<string, array{login: string, name: string, email: string}> keyed by login */
    public array $authors = [];

    /** @var array<int, array> */
    public array $posts = [];

    /** @var array<int, string> attachment id => file URL */
    public array $attachments = [];

    /** @var array<string, int> what was left out, e.g. ['page' => 5, 'trashed post' => 1] */
    public array $skipped = [];

    public static function parse(string $path): self
    {
        $export = new self();
        $reader = new XMLReader();

        $previous = libxml_use_internal_errors(true);
        try {
            // LIBXML_NONET: never fetch anything over the network while parsing.
            if (! $reader->open($path, null, LIBXML_NONET | LIBXML_COMPACT)) {
                throw new RuntimeException('The file could not be opened.');
            }
            $export->read($reader);
        } finally {
            $reader->close();
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        if (! $export->looksValid) {
            throw new RuntimeException('This does not look like a WordPress export. In WordPress go to Tools → Export, choose "Posts" (or "All content") and upload the .xml file it gives you.');
        }

        $export->finish();

        return $export;
    }

    private function read(XMLReader $reader): void
    {
        $more = $reader->read();
        while ($more) {
            if ($reader->nodeType === XMLReader::ELEMENT && $reader->depth === 2) {
                switch ($reader->name) {
                    case 'wp:wxr_version':
                        $this->looksValid = true;
                        break;
                    case 'wp:base_site_url':
                        $this->siteUrl = trim($reader->readString());
                        break;
                    case 'wp:author':
                        $node = @$reader->expand(new DOMDocument());
                        if ($node instanceof DOMElement) {
                            $this->addAuthor($node);
                        }
                        $more = $reader->next();
                        continue 2;
                    case 'item':
                        $node = @$reader->expand(new DOMDocument());
                        if ($node instanceof DOMElement) {
                            $this->addItem($node);
                        }
                        $more = $reader->next();
                        continue 2;
                }
            }
            $more = $reader->read();
        }

        foreach (libxml_get_errors() as $error) {
            if ($error->level >= LIBXML_ERR_ERROR) {
                throw new RuntimeException('The file is damaged or was cut off, so nothing was imported (' . trim($error->message) . ' on line ' . $error->line . ').');
            }
        }
    }

    private function addAuthor(DOMElement $node): void
    {
        $fields = $this->children($node);
        $login = trim($fields['wp:author_login'] ?? '');
        if ($login === '') {
            return;
        }
        $this->authors[$login] = [
            'login' => $login,
            'name' => trim($fields['wp:author_display_name'] ?? '') ?: $login,
            'email' => trim($fields['wp:author_email'] ?? ''),
            'id' => (int) ($fields['wp:author_id'] ?? 0),
        ];
    }

    private function addItem(DOMElement $item): void
    {
        $f = ['categories' => [], 'meta' => [], 'comments' => []];

        foreach ($item->childNodes as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }
            switch ($child->nodeName) {
                case 'title': $f['title'] = $child->textContent; break;
                case 'link': $f['link'] = trim($child->textContent); break;
                case 'dc:creator': $f['author'] = trim($child->textContent); break;
                case 'content:encoded': $f['content'] = $child->textContent; break;
                case 'excerpt:encoded': $f['excerpt'] = $child->textContent; break;
                case 'wp:post_id': $f['id'] = (int) $child->textContent; break;
                case 'wp:post_name': $f['slug'] = trim($child->textContent); break;
                case 'wp:status': $f['status'] = trim($child->textContent); break;
                case 'wp:post_type': $f['type'] = trim($child->textContent); break;
                case 'wp:post_date': $f['date'] = trim($child->textContent); break;
                case 'wp:post_date_gmt': $f['date_gmt'] = trim($child->textContent); break;
                case 'wp:post_modified': $f['modified'] = trim($child->textContent); break;
                case 'wp:post_modified_gmt': $f['modified_gmt'] = trim($child->textContent); break;
                case 'wp:attachment_url': $f['attachment_url'] = trim($child->textContent); break;
                case 'category':
                    $domain = $child->getAttribute('domain');
                    if (in_array($domain, ['category', 'post_tag'], true) && trim($child->textContent) !== '') {
                        $f['categories'][] = ['domain' => $domain, 'name' => trim($child->textContent), 'slug' => $child->getAttribute('nicename')];
                    }
                    break;
                case 'wp:postmeta':
                    $meta = $this->children($child);
                    $key = $meta['wp:meta_key'] ?? '';
                    if (in_array($key, self::META_KEYS, true) && ! isset($f['meta'][$key])) {
                        $f['meta'][$key] = $meta['wp:meta_value'] ?? '';
                    }
                    break;
                case 'wp:comment':
                    $f['comments'][] = $this->comment($child);
                    break;
            }
        }

        $type = $f['type'] ?? 'post';
        $status = $f['status'] ?? '';

        if ($type === 'attachment') {
            if (! empty($f['id']) && ! empty($f['attachment_url'])) {
                $this->attachments[$f['id']] = $f['attachment_url'];
            }

            return;
        }
        if ($type !== 'post') {
            $this->skip($type === 'page' ? 'page' : 'menu or other item');

            return;
        }
        if (! in_array($status, self::IMPORTABLE, true)) {
            $this->skip($status === 'trash' ? 'trashed post' : 'auto-saved post');

            return;
        }

        $this->posts[] = $f + ['title' => '', 'content' => '', 'excerpt' => '', 'slug' => '', 'author' => '', 'link' => '', 'id' => 0];
    }

    private function comment(DOMElement $node): array
    {
        $c = $this->children($node);

        return [
            'id' => (int) ($c['wp:comment_id'] ?? 0),
            'parent' => (int) ($c['wp:comment_parent'] ?? 0),
            'user_id' => (int) ($c['wp:comment_user_id'] ?? 0),
            'author' => trim($c['wp:comment_author'] ?? ''),
            'email' => trim($c['wp:comment_author_email'] ?? ''),
            'ip' => trim($c['wp:comment_author_IP'] ?? ''),
            'date_gmt' => trim($c['wp:comment_date_gmt'] ?? ''),
            'content' => $c['wp:comment_content'] ?? '',
            'approved' => trim($c['wp:comment_approved'] ?? '0'), // 1 | 0 | spam | trash
            'type' => trim($c['wp:comment_type'] ?? '') ?: 'comment',
        ];
    }

    /** Text of each direct child element, keyed by its qualified name. */
    private function children(DOMElement $node): array
    {
        $out = [];
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMElement && ! isset($out[$child->nodeName])) {
                $out[$child->nodeName] = $child->textContent;
            }
        }

        return $out;
    }

    private function skip(string $what): void
    {
        $this->skipped[$what] = ($this->skipped[$what] ?? 0) + 1;
    }

    /** Attachments can appear after the posts that use them, so resolve once the whole file is read. */
    private function finish(): void
    {
        $this->siteUrl = rtrim($this->siteUrl, '/');
        foreach ($this->posts as &$post) {
            $thumb = (int) ($post['meta']['_thumbnail_id'] ?? 0);
            $post['thumbnail'] = $thumb && isset($this->attachments[$thumb]) ? $this->attachments[$thumb] : null;
        }
    }

    /** "astrochaitanya.com" for https://www.astrochaitanya.com/blog */
    public static function hostOf(?string $url): string
    {
        $host = strtolower((string) parse_url((string) $url, PHP_URL_HOST));

        return Str::startsWith($host, 'www.') ? substr($host, 4) : $host;
    }

    public function host(): string
    {
        return self::hostOf($this->siteUrl);
    }
}
