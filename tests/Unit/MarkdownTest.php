<?php

namespace Tests\Unit;

use App\Core\Markdown;
use Tests\TestCase;

class MarkdownTest extends TestCase
{
    public function test_basic_markdown(): void
    {
        $html = Markdown::toHtml("# Title\n\nSome **bold**, *italic* and `code <b>`.\n\n- one\n- two\n\n1. first\n2. second\n\n> quoted\n\n---\n\n[Site](https://example.com) [Mail](mailto:a@example.com) [Page](/about)");
        $this->assertStringContainsString('<h1>Title</h1>', $html);
        $this->assertStringContainsString('<strong>bold</strong>', $html);
        $this->assertStringContainsString('<em>italic</em>', $html);
        $this->assertStringContainsString('<code>code &lt;b&gt;</code>', $html);
        $this->assertStringContainsString("<ul>\n<li>one</li>\n<li>two</li>\n</ul>", $html);
        $this->assertStringContainsString("<ol>\n<li>first</li>\n<li>second</li>\n</ol>", $html);
        $this->assertStringContainsString("<blockquote>\n<p>quoted</p>\n</blockquote>", $html);
        $this->assertStringContainsString('<hr>', $html);
        $this->assertStringContainsString('<a href="https://example.com" rel="noopener nofollow">Site</a>', $html);
        $this->assertStringContainsString('<a href="mailto:a@example.com">Mail</a>', $html);
        $this->assertStringContainsString('<a href="/about">Page</a>', $html);
    }

    public function test_raw_html_is_escaped(): void
    {
        $html = Markdown::toHtml("<script>alert('x')</script>\n\n<img src=x onerror=alert(1)>\n\n**<iframe src=\"https://evil\">**");
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('<iframe', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $html);
    }

    public function test_unsafe_links_are_removed(): void
    {
        foreach (['javascript:alert(1)', 'JaVaScRiPt:alert(1)', 'data:text/html;base64,PHNjcmlwdD4=', 'vbscript:msgbox(1)', '//evil.example', '&#106;avascript:alert(1)', 'java%0Ascript:alert(1)', 'file:///etc/passwd'] as $url) {
            $html = Markdown::toHtml("[click]({$url})");
            $this->assertStringNotContainsString('<a', $html, "Link to {$url} should be dropped.");
            $this->assertStringContainsString('click', $html);
        }
    }

    public function test_link_text_and_attributes_are_escaped(): void
    {
        $html = Markdown::toHtml('[<b>x</b>](https://example.com/?a="onmouseover=alert(1) "Title "quoted")');
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringNotContainsString('" onmouseover', $html);
        $html = Markdown::toHtml('[x](https://example.com/a"onclick="alert(1))');
        $this->assertStringNotContainsString('onclick="alert', $html);
    }
}
