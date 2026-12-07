<?php

namespace App\Cms;

use App\Models\BlogPost;
use Illuminate\Support\Str;

/**
 * Turns a post's visible sections into what the page needs: anchored blocks,
 * the "On this page" list, FAQ pairs and reading time. Also holds the small
 * text helpers used by the section partials.
 */
class BlogDocument
{
    private const WORDS_PER_MINUTE = 200;

    /** @var array<int, array{type: string, data: array, anchor: ?string}> */
    public array $blocks = [];

    /** @var array<int, array{id: string, label: string}> */
    public array $toc = [];

    /** @var array<int, array{question: string, answer: string}> */
    public array $faqs = [];

    public int $minutes = 1;

    private array $anchors = ['comments' => true, 'main' => true];

    public static function for(BlogPost $post): self
    {
        $doc = new self();
        $words = str_word_count(strip_tags((string) $post->lead));
        $types = BlogSectionTypes::all();

        foreach ($post->sections->where('is_visible', true) as $section) {
            $def = $types[$section->type] ?? null;
            if (! $def) {
                continue;
            }
            $data = $section->content ?? [];
            $anchor = null;

            if ($section->type === 'author_box' && trim($data['heading'] ?? '') === '' && $post->author) {
                $data['heading'] = 'About ' . $post->author->name;
            }

            $heading = trim((string) ($data['heading'] ?? ''));
            if ($heading !== '') {
                $anchor = $doc->anchor($heading);
                if ($def['toc']) {
                    $doc->toc[] = ['id' => $anchor, 'label' => trim($data['nav_label'] ?? '') ?: $heading];
                }
            }

            if ($section->type === 'rich_text') {
                // Headings typed inside the editor get anchors and join the list too.
                $data['body'] = $doc->anchorHeadings((string) ($data['body'] ?? ''));
            }

            if ($section->type === 'faq') {
                foreach ($data['items'] ?? [] as $item) {
                    $q = trim((string) ($item['question'] ?? ''));
                    $a = trim((string) ($item['answer'] ?? ''));
                    if ($q !== '' && $a !== '') {
                        $doc->faqs[] = ['question' => $q, 'answer' => $a];
                    }
                }
            }

            $words += self::countWords($def['fields'], $data);
            $doc->blocks[] = ['type' => $section->type, 'data' => $data, 'anchor' => $anchor];
        }

        $doc->minutes = max(1, (int) ceil($words / self::WORDS_PER_MINUTE));

        return $doc;
    }

    /** First button of the given style across all CTA sections (used by the mobile bar). */
    public function ctaButton(string $style): ?array
    {
        foreach ($this->blocks as $block) {
            if ($block['type'] !== 'cta') {
                continue;
            }
            foreach ($block['data']['buttons'] ?? [] as $button) {
                if (($button['style'] ?? '') === $style && ! empty($button['label']) && ! empty($button['url'])) {
                    return $button;
                }
            }
        }

        return null;
    }

    /** Allow light inline markup in plain-text fields. */
    public static function inline(?string $text): string
    {
        return strip_tags((string) $text, '<strong><b><em><i><a><br>');
    }

    /** Blank-line separated text -> paragraphs. */
    public static function paragraphs(?string $text): string
    {
        $out = '';
        foreach (preg_split('/\R\s*\R/', trim((string) $text)) as $chunk) {
            if (trim($chunk) !== '') {
                $out .= '<p>' . nl2br(self::inline(trim($chunk)), false) . '</p>';
            }
        }

        return $out;
    }

    /** @return string[] non-empty lines */
    public static function lines(?string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $text)), 'strlen'));
    }

    /** @return string[] cells of a `a | b | c` row */
    public static function cells(?string $row): array
    {
        return array_map('trim', explode('|', (string) $row));
    }

    /** Embed URL for a YouTube or Vimeo link, null for anything else. */
    public static function embedUrl(?string $url): ?string
    {
        $url = (string) $url;
        if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/))([\w-]{11})~', $url, $m)) {
            return 'https://www.youtube-nocookie.com/embed/' . $m[1];
        }
        if (preg_match('~vimeo\.com/(?:video/)?(\d+)~', $url, $m)) {
            return 'https://player.vimeo.com/video/' . $m[1];
        }

        return null;
    }

    private function anchor(string $text): string
    {
        $base = Str::slug(strip_tags($text)) ?: 'section';
        $id = $base;
        for ($i = 2; isset($this->anchors[$id]); $i++) {
            $id = $base . '-' . $i;
        }
        $this->anchors[$id] = true;

        return $id;
    }

    private function anchorHeadings(string $html): string
    {
        return preg_replace_callback('~<h2\b([^>]*)>(.*?)</h2>~is', function ($m) {
            $label = trim(html_entity_decode(strip_tags($m[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'), " \t\n\r\0\x0B\u{A0}");
            if ($label === '') {
                return $m[0];
            }
            if (preg_match('~\bid=["\']([^"\']+)["\']~i', $m[1], $existing)) {
                $id = $existing[1];
                $attrs = $m[1];
            } else {
                $id = $this->anchor($label);
                $attrs = ' id="' . $id . '"' . $m[1];
            }
            $this->toc[] = ['id' => $id, 'label' => $label];

            return "<h2{$attrs}>{$m[2]}</h2>";
        }, $html) ?? $html;
    }

    private static function countWords(array $fields, array $data): int
    {
        $count = 0;
        foreach ($fields as $name => $field) {
            $value = $data[$name] ?? null;
            if ($field['type'] === 'repeater') {
                foreach ((array) $value as $row) {
                    $count += self::countWords($field['fields'], (array) $row);
                }
            } elseif (in_array($field['type'], ['text', 'textarea', 'richtext'], true) && $name !== 'nav_label' && $name !== 'url') {
                $count += str_word_count(html_entity_decode(strip_tags(str_replace('<', ' <', (string) $value))));
            }
        }

        return $count;
    }
}
