<?php

namespace Tests\Unit;

use App\Support\Text\RichText;
use Tests\TestCase;

class RichTextTest extends TestCase
{
    public function test_the_editors_formatting_survives(): void
    {
        $html = '<h2>Safety</h2><p>Wear <strong>helmets</strong>, <em>always</em>, <u>please</u> and <s>never</s> skip.</p>'
            .'<ul><li>One</li><li>Two</li></ul><ol><li>First</li></ol><blockquote>Quote</blockquote>'
            .'<p class="ql-align-center">Centered</p><p><span style="color: rgb(230, 0, 0);">Red</span> <span style="background-color:#ff0">Yellow</span></p>'
            .'<p><a href="https://example.com/a?b=1&amp;c=2">link</a></p>';

        $clean = RichText::clean($html);

        $this->assertStringContainsString('<h2>Safety</h2>', $clean);
        $this->assertStringContainsString('<strong>helmets</strong>', $clean);
        $this->assertStringContainsString('<em>always</em>', $clean);
        $this->assertStringContainsString('<u>please</u>', $clean);
        $this->assertStringContainsString('<s>never</s>', $clean);
        $this->assertStringContainsString('<ul><li>One</li><li>Two</li></ul>', $clean);
        $this->assertStringContainsString('<ol><li>First</li></ol>', $clean);
        $this->assertStringContainsString('<blockquote>Quote</blockquote>', $clean);
        $this->assertStringContainsString('<p style="text-align:center">Centered</p>', $clean);
        $this->assertStringContainsString('<span style="color:#e60000">Red</span>', $clean);
        $this->assertStringContainsString('<span style="background-color:#ffff00">Yellow</span>', $clean);
        $this->assertStringContainsString('<a href="https://example.com/a?b=1&amp;c=2" target="_blank" rel="noopener noreferrer">link</a>', $clean);
    }

    public function test_nothing_dangerous_gets_through(): void
    {
        $evil = '<p onclick="steal()">Hi<script>alert(1)</script></p><img src=x onerror=alert(1)><iframe src="//evil"></iframe>'
            .'<a href="javascript:alert(1)">bad</a><a href=" JaVaScRiPt:alert(1)">bad2</a><a href="data:text/html,x">bad3</a>'
            .'<span style="color:red;position:fixed;background:url(javascript:x)">x</span><style>p{display:none}</style>'
            .'<p style="color: expression(alert(1))">y</p><svg onload=alert(1)></svg><a href="https://ok.test" onmouseover="x()">fine</a>';

        $clean = RichText::clean($evil);

        foreach (['script', 'alert', 'onclick', 'onerror', 'iframe', 'javascript', 'data:', 'position', 'url(', 'expression', 'svg', 'onmouseover', 'display'] as $needle) {
            $this->assertStringNotContainsStringIgnoringCase($needle, $clean, "found {$needle} in: {$clean}");
        }
        $this->assertStringContainsString('<a href="https://ok.test" target="_blank" rel="noopener noreferrer">fine</a>', $clean);
        $this->assertStringContainsString('Hi', $clean);
    }

    public function test_the_editors_blank_state_is_empty(): void
    {
        $this->assertSame('', RichText::clean('<p><br></p>'));
        $this->assertSame('', RichText::clean('   '));
        $this->assertSame('', RichText::clean(null));
        $this->assertSame('', RichText::clean('<p></p><script>x</script>'));
    }

    public function test_loose_text_gets_a_paragraph_and_unknown_tags_are_unwrapped(): void
    {
        $this->assertSame('<p>Just text</p>', RichText::clean('Just text'));
        $this->assertSame('<p>kept words</p>', RichText::clean('<p><font face="x">kept</font> <custom-tag>words</custom-tag></p>'));
    }

    public function test_plain_text_keeps_the_reading_order(): void
    {
        $html = '<h2>Title</h2><p>First <strong>line</strong><br>second line</p><ul><li>One</li><li>Two</li></ul><ol><li>A</li><li>B</li></ol><p><a href="https://x.test">site</a></p>';

        $this->assertSame("Title\n\nFirst line\nsecond line\n\n• One\n• Two\n\n1. A\n2. B\n\nsite (https://x.test)", RichText::toPlain($html));
        $this->assertSame('Already plain & simple', RichText::toPlain('Already plain & simple'));
        $this->assertSame('a & b', RichText::toPlain('<p>a &amp; b</p>'));
        $this->assertSame('', RichText::toPlain('<script>x</script>'));
    }

    public function test_plain_text_becomes_paragraphs_for_the_editor(): void
    {
        $this->assertSame('<p>One<br>two</p><p>Three &amp; four</p>', RichText::fromPlain("One\ntwo\n\nThree & four"));
        $this->assertSame('', RichText::fromPlain(''));
    }

    public function test_deeply_nested_garbage_is_cut_off(): void
    {
        $deep = str_repeat('<div>', 200).'text'.str_repeat('</div>', 200);

        $this->assertLessThan(5000, strlen(RichText::clean($deep)));
    }
}
