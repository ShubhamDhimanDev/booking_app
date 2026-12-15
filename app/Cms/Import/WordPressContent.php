<?php

namespace App\Cms\Import;

use App\Cms\BlogDocument;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use DOMXPath;

/**
 * Turns the HTML body of a WordPress post into blog sections.
 *
 *  - every <h2> starts a new "Text" section with that heading (so "On this page" works)
 *  - a lone image / <figure> becomes an "Image" section, a lone YouTube/Vimeo link a "Video" section
 *  - a lone link (what page-builder buttons export as) becomes a "Call to action" button
 *  - everything else stays as HTML in "Text" sections, cleaned of scripts, event handlers,
 *    classes, srcset and inline styles (only text alignment is kept)
 */
class WordPressContent
{
    /** Tags that mean the content already has paragraphs (so wpautop-style wrapping is not needed). */
    private const BLOCK_TAGS = '~<(p|div|h[1-6]|ul|ol|table|blockquote|figure|section|pre)\b~i';

    private const ALLOWED_ATTRIBUTES = ['href', 'src', 'alt', 'title', 'target', 'rel', 'id', 'colspan', 'rowspan', 'start', 'reversed'];

    private const VIDEO_HOSTS = ['youtube.com', 'youtube-nocookie.com', 'youtu.be', 'vimeo.com'];

    /** @var callable(string, string): string  Maps a URL; second argument is 'image' or 'link'. */
    private $mapUrl;

    /** @var array<int, array{type: string, content: array}> */
    private array $sections = [];

    private ?array $pendingCta = null;

    private string $heading = '';

    private string $buffer = '';

    private ?array $leadImage = null;

    private bool $sawHeading = false;

    private bool $wantLeadImage;

    private function __construct(callable $mapUrl, bool $takeLeadImage)
    {
        $this->mapUrl = $mapUrl;
        $this->wantLeadImage = $takeLeadImage;
    }

    /**
     * @param  callable(string, string): string|null  $mapUrl  rewrites image and link URLs (default: unchanged)
     * @param  bool  $takeLeadImage  lift the first image that comes before any heading out of the body
     * @return array{sections: array<int, array{type: string, content: array}>, lead_image: array{src: string, alt: string}|null}
     */
    public static function convert(string $html, ?callable $mapUrl = null, bool $takeLeadImage = false): array
    {
        $converter = new self($mapUrl ?? fn (string $url) => $url, $takeLeadImage);

        return $converter->run($html);
    }

    private function run(string $html): array
    {
        $html = $this->prepare($html);
        if (trim($html) === '') {
            return ['sections' => [], 'lead_image' => null];
        }

        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>' . $html . '</body></html>');
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $body = $dom->getElementsByTagName('body')->item(0);
        if (! $body) {
            return ['sections' => [], 'lead_image' => null];
        }

        $this->clean($dom, $body);

        foreach (iterator_to_array($body->childNodes) as $node) {
            $this->take($dom, $node);
        }
        $this->flush();

        return ['sections' => $this->sections, 'lead_image' => $this->leadImage];
    }

    /** Plain-text WordPress content (classic editor) has no <p> tags: add them like WordPress does when it shows the post. */
    private function prepare(string $html): string
    {
        $html = str_replace(["\r\n", "\r"], "\n", $html);
        $caption = '~\[caption[^\]]*\]\s*((?:<a\b[^>]*>\s*)?<img\b[^>]*>(?:\s*</a>)?)\s*(.*?)\s*\[/caption\]~is';
        $figure = fn ($m) => '<figure>' . $m[1] . (trim($m[2]) !== '' ? '<figcaption>' . $m[2] . '</figcaption>' : '') . '</figure>';

        if (trim($html) === '' || preg_match(self::BLOCK_TAGS, $html)) {
            return preg_replace_callback($caption, $figure, $html) ?? $html;
        }

        $chunks = [];
        foreach (preg_split('~\n\s*\n~', trim($html)) as $chunk) {
            $chunk = trim($chunk);
            $chunks[] = preg_match('~^' . substr($caption, 1, -3) . '$~is', $chunk)
                ? preg_replace_callback($caption, $figure, $chunk)
                : '<p>' . nl2br($chunk, false) . '</p>';
        }

        return implode("\n", $chunks);
    }

    // ---- cleaning ---------------------------------------------------------------------------

    private function clean(DOMDocument $dom, DOMElement $body): void
    {
        $xpath = new DOMXPath($dom);

        foreach ($xpath->query('//script|//style|//noscript|//object|//embed|//form|//comment()') as $node) {
            $node->parentNode->removeChild($node);
        }

        foreach ($xpath->query('//iframe') as $iframe) {
            if (! $this->isVideoUrl($iframe->getAttribute('src'))) {
                $iframe->parentNode->removeChild($iframe);
            }
        }

        foreach (iterator_to_array($xpath->query('//*')) as $el) {
            if ($el->nodeName === 'iframe') {
                continue;
            }
            $this->cleanAttributes($el);
        }

        foreach ($xpath->query('//img') as $img) {
            $src = trim($img->getAttribute('src'));
            if ($src === '') {
                $img->parentNode->removeChild($img);
                continue;
            }
            $img->setAttribute('src', ($this->mapUrl)($src, 'image'));
            $img->setAttribute('loading', 'lazy');
        }

        foreach ($xpath->query('//a[@href]') as $a) {
            $href = trim($a->getAttribute('href'));
            if (preg_match('~^\s*(javascript|data|vbscript):~i', $href)) {
                $a->removeAttribute('href');
            } elseif ($href !== '' && $href[0] !== '#' && ! preg_match('~^(mailto|tel):~i', $href)) {
                $a->setAttribute('href', ($this->mapUrl)($href, 'link'));
            }
        }

        // Spans left with no attributes (the usual editor leftovers) add nothing: unwrap them.
        foreach (array_reverse(iterator_to_array($xpath->query('//span[not(@*)]'))) as $span) {
            $this->unwrap($span);
        }

        // Empty inline tags and empty paragraphs / headings (page builders leave plenty of both).
        do {
            $removed = 0;
            foreach (iterator_to_array($xpath->query('//b|//strong|//i|//em|//u|//span|//a[not(@href)]|//p|//h2|//h3|//h4|//h5|//h6')) as $el) {
                if ($el->parentNode && $this->isEmpty($el)) {
                    $el->parentNode->removeChild($el);
                    $removed++;
                }
            }
        } while ($removed > 0);
    }

    private function cleanAttributes(DOMElement $el): void
    {
        $align = null;
        if (preg_match('~text-align\s*:\s*(left|center|right|justify)~i', $el->getAttribute('style'), $m)) {
            $align = 'text-align: ' . strtolower($m[1]);
        }

        foreach (iterator_to_array($el->attributes) as $attr) {
            if (! in_array($attr->name, self::ALLOWED_ATTRIBUTES, true)) {
                $el->removeAttribute($attr->name);
            }
        }

        if ($align && in_array($el->nodeName, ['p', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'li', 'td', 'th'], true)) {
            $el->setAttribute('style', $align);
        }
    }

    private function isEmpty(DOMElement $el): bool
    {
        if ($el->getElementsByTagName('img')->length || $el->getElementsByTagName('iframe')->length) {
            return false;
        }
        $text = preg_replace('~[\s\x{00A0}\x{200B}]+~u', '', $el->textContent);

        return $text === '' || $text === null;
    }

    private function unwrap(DOMElement $el): void
    {
        $parent = $el->parentNode;
        while ($el->firstChild) {
            $parent->insertBefore($el->firstChild, $el);
        }
        $parent->removeChild($el);
    }

    // ---- sectioning -------------------------------------------------------------------------

    private function take(DOMDocument $dom, DOMNode $node): void
    {
        if ($node instanceof DOMText) {
            $text = trim($node->textContent);
            if ($text !== '') {
                $this->append('<p>' . htmlspecialchars($text, ENT_QUOTES | ENT_HTML5) . '</p>');
            }

            return;
        }
        if (! $node instanceof DOMElement) {
            return;
        }

        $tag = $node->nodeName;

        if ($tag === 'h2') {
            $this->flush();
            $this->heading = $this->plain($node);
            $this->sawHeading = true;

            return;
        }

        if ($image = $this->loneImage($node)) {
            // Lifted out of the text without cutting the intro in two.
            if ($this->wantLeadImage && ! $this->sawHeading && ! $this->leadImage) {
                $this->leadImage = ['src' => $image['image'], 'alt' => $image['alt']];

                return;
            }
            $this->flush();
            $this->sections[] = ['type' => 'image', 'content' => $image + ['caption' => $image['caption'] ?? '']];

            return;
        }

        if ($video = $this->loneVideo($node)) {
            $this->flush();
            $this->sections[] = ['type' => 'video', 'content' => ['heading' => '', 'nav_label' => '', 'url' => $video, 'caption' => '']];

            return;
        }

        if ($tag === 'a' && $node->hasAttribute('href') && $this->plain($node) !== '' && mb_strlen($this->plain($node)) <= 60) {
            $this->flushText();
            $this->pendingCta ??= ['type' => 'cta', 'content' => ['heading' => '', 'text' => '', 'buttons' => [], 'disclaimer' => '']];
            $this->pendingCta['content']['buttons'][] = ['label' => $this->plain($node), 'url' => $node->getAttribute('href'), 'style' => 'gold'];

            return;
        }

        $this->append($dom->saveHTML($node));
    }

    private function append(string $html): void
    {
        $this->flushCta();
        $this->buffer .= $html . "\n";
    }

    private function flush(): void
    {
        $this->flushText();
        $this->flushCta();
        $this->heading = '';
    }

    private function flushText(): void
    {
        $body = trim($this->buffer);
        $this->buffer = '';

        if ($body === '' && $this->heading === '') {
            return;
        }

        $this->sections[] = ['type' => 'rich_text', 'content' => ['heading' => $this->heading, 'nav_label' => '', 'body' => $body]];
        $this->heading = '';
    }

    private function flushCta(): void
    {
        if ($this->pendingCta) {
            $this->sections[] = $this->pendingCta;
            $this->pendingCta = null;
        }
    }

    /** @return array{image: string, alt: string, caption: string}|null */
    private function loneImage(DOMElement $node): ?array
    {
        if ($node->nodeName === 'img') {
            $img = $node;
            $caption = '';
        } elseif (in_array($node->nodeName, ['p', 'figure'], true)) {
            $images = $node->getElementsByTagName('img');
            if ($images->length !== 1) {
                return null;
            }
            $img = $images->item(0);

            $caption = '';
            $captions = $node->getElementsByTagName('figcaption');
            if ($captions->length) {
                $caption = $this->plain($captions->item(0));
            }
            // Anything besides the picture (and its caption) means this is text with an image in it.
            $rest = $this->plain($node);
            if ($rest !== '' && $rest !== $caption) {
                return null;
            }
            // A linked picture keeps its link, so leave it in the text.
            if ($img->parentNode !== $node && $img->parentNode->nodeName === 'a') {
                return null;
            }
        } else {
            return null;
        }

        return ['image' => $img->getAttribute('src'), 'alt' => $img->getAttribute('alt'), 'caption' => $caption];
    }

    /** A paragraph / embed block that holds nothing but a YouTube or Vimeo link, or such an iframe. */
    private function loneVideo(DOMElement $node): ?string
    {
        if ($node->nodeName === 'iframe') {
            $url = $node->getAttribute('src');
        } elseif (in_array($node->nodeName, ['p', 'figure', 'div'], true)) {
            $iframes = $node->getElementsByTagName('iframe');
            $url = $iframes->length === 1 && $this->plain($node) === '' ? $iframes->item(0)->getAttribute('src') : $this->plain($node);
        } else {
            return null;
        }

        return filter_var($url, FILTER_VALIDATE_URL) && BlogDocument::embedUrl($url) ? $url : null;
    }

    private function isVideoUrl(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        foreach (self::VIDEO_HOSTS as $allowed) {
            if ($host === $allowed || str_ends_with($host, '.' . $allowed)) {
                return true;
            }
        }

        return false;
    }

    /** Visible text of a node on one line. */
    private function plain(DOMNode $node): string
    {
        return trim(preg_replace('~[\s\x{00A0}]+~u', ' ', $node->textContent) ?? '');
    }
}
