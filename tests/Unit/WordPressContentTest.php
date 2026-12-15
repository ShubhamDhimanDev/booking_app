<?php

namespace Tests\Unit;

use App\Cms\Import\WordPressContent;
use PHPUnit\Framework\TestCase;

class WordPressContentTest extends TestCase
{
    private function types(array $result): array
    {
        return array_column($result['sections'], 'type');
    }

    public function test_headings_split_the_text_into_sections()
    {
        $r = WordPressContent::convert('<p>Intro</p><h2>One</h2><p>a</p><h3>Sub</h3><p>b</p><h2>Two</h2><p>c</p>');

        $this->assertSame(['rich_text', 'rich_text', 'rich_text'], $this->types($r));
        $this->assertSame('', $r['sections'][0]['content']['heading']);
        $this->assertSame('One', $r['sections'][1]['content']['heading']);
        $this->assertStringContainsString('<h3>Sub</h3>', $r['sections'][1]['content']['body']);
        $this->assertSame('Two', $r['sections'][2]['content']['heading']);
    }

    public function test_lone_image_link_and_video_become_their_own_sections()
    {
        $r = WordPressContent::convert(
            '<p>Intro</p><img src="https://x.test/a.png" alt="A"> <a href="https://x.test/go"> Book now </a>' .
            '<p>https://youtu.be/dQw4w9WgXcQ</p><figure><img src="https://x.test/b.png"><figcaption>Cap</figcaption></figure>'
        );

        $this->assertSame(['rich_text', 'image', 'cta', 'video', 'image'], $this->types($r));
        $this->assertSame('https://x.test/a.png', $r['sections'][1]['content']['image']);
        $this->assertSame('Book now', $r['sections'][2]['content']['buttons'][0]['label']);
        $this->assertSame('https://youtu.be/dQw4w9WgXcQ', $r['sections'][3]['content']['url']);
        $this->assertSame('Cap', $r['sections'][4]['content']['caption']);
    }

    public function test_lead_image_is_lifted_out_only_before_the_first_heading()
    {
        $html = '<p>Intro</p><img src="https://x.test/lead.png" alt="L"><p>More</p><h2>H</h2><img src="https://x.test/later.png">';

        $r = WordPressContent::convert($html, null, true);
        $this->assertSame(['src' => 'https://x.test/lead.png', 'alt' => 'L'], $r['lead_image']);
        $this->assertSame(['rich_text', 'rich_text', 'image'], $this->types($r)); // intro stays in one block; the image after the heading stays

        $this->assertNull(WordPressContent::convert($html)['lead_image']);
    }

    public function test_markup_is_cleaned()
    {
        $r = WordPressContent::convert(
            '<p style="color:#fff; text-align:center" class="x"><span style="font-weight:400">Hi</span><script>alert(1)</script>' .
            '<a href="javascript:alert(1)" onclick="x()">bad</a></p><p>&nbsp;</p><h2> </h2>' .
            '<iframe src="https://evil.test/x"></iframe><p>pic <img src="a.png" srcset="a.png 1x" width="9" class="wp-image-1"></p>'
        );
        $body = $r['sections'][0]['content']['body'];

        $this->assertStringContainsString('<p style="text-align: center">Hi', $body);
        $this->assertStringNotContainsString('script', $body);
        $this->assertStringNotContainsString('javascript', $body);
        $this->assertStringNotContainsString('onclick', $body);
        $this->assertStringNotContainsString('iframe', $body);
        $this->assertStringNotContainsString('srcset', $body);
        $this->assertStringNotContainsString('class=', $body);
        $this->assertStringNotContainsString('&nbsp;', $body);
        $this->assertCount(1, $r['sections']);
    }

    public function test_classic_editor_text_gets_paragraphs_and_captions_become_figures()
    {
        $r = WordPressContent::convert("First paragraph\nsecond line\n\nSecond paragraph\n\n[caption id=\"a\" width=\"1\"]<img src=\"https://x.test/c.png\" /> Nice view[/caption]");

        $this->assertSame(['rich_text', 'image'], $this->types($r));
        $this->assertStringContainsString("<p>First paragraph<br>\nsecond line</p>", $r['sections'][0]['content']['body']);
        $this->assertSame('Nice view', $r['sections'][1]['content']['caption']);
    }

    public function test_urls_are_passed_through_the_mapper()
    {
        $r = WordPressContent::convert(
            '<p><a href="https://old.test/a/">a</a> <a href="#top">top</a></p><img src="https://old.test/i.png">',
            fn ($url, $kind) => $kind === 'image' ? '/local.png' : '/new' . parse_url($url, PHP_URL_PATH)
        );

        $this->assertStringContainsString('href="/new/a/"', $r['sections'][0]['content']['body']);
        $this->assertStringContainsString('href="#top"', $r['sections'][0]['content']['body']);
        $this->assertSame('/local.png', $r['sections'][1]['content']['image']);
    }
}
