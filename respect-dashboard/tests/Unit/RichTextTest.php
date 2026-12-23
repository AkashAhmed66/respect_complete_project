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

    public function test_the_advanced_formats_survive(): void
    {
        $html = '<p data-indent="2" style="text-align:right">Indented</p>'
            .'<p>m<sup>2</sup> H<sub>2</sub>O <span style="font-size:large;color:#ff0000">big red</span> <span class="ql-size-huge">huge</span></p>'
            .'<ul data-check="1"><li data-done="1">Done</li><li>To do</li></ul>'
            .'<ul><li>One<ul><li>Nested</li></ul></li></ul>'
            .'<div data-callout="warning">Wear gloves</div><hr><div data-youtube="dQw4w9WgXcQ"></div>'
            .'<img data-file="1766999999_abcdefghij.jpg" alt="Exit door"><p><a href="https://x.test" data-button="1">Open</a></p>'
            .'<table><tr><th>Shift</th><th>Time</th></tr><tr><td>Day</td><td>8-4</td></tr></table>';

        $clean = RichText::clean($html);

        $this->assertStringContainsString('<p data-indent="2" style="text-align:right">Indented</p>', $clean);
        $this->assertStringContainsString('m<sup>2</sup> H<sub>2</sub>O', $clean);
        $this->assertStringContainsString('<span style="color:#ff0000;font-size:large">big red</span>', $clean);
        $this->assertStringContainsString('<span style="font-size:huge">huge</span>', $clean);
        $this->assertStringContainsString('<ul data-check="1"><li data-done="1">Done</li><li>To do</li></ul>', $clean);
        $this->assertStringContainsString('<ul><li>One<ul><li>Nested</li></ul></li></ul>', $clean);
        $this->assertStringContainsString('<div data-callout="warning">Wear gloves</div>', $clean);
        $this->assertStringContainsString('<hr>', $clean);
        $this->assertStringContainsString('<div data-youtube="dQw4w9WgXcQ"></div>', $clean);
        $this->assertStringContainsString('<img data-file="1766999999_abcdefghij.jpg" alt="Exit door">', $clean);
        $this->assertStringContainsString('<a href="https://x.test" data-button="1" target="_blank" rel="noopener noreferrer">Open</a>', $clean);
        $this->assertStringContainsString('<table><tr><th>Shift</th><th>Time</th></tr><tr><td>Day</td><td>8-4</td></tr></table>', $clean);
    }

    public function test_quills_own_class_names_are_understood_too(): void
    {
        $clean = RichText::clean('<p class="ql-indent-3 ql-align-center">x</p><ul data-checked="true"><li>done</li></ul><ul data-checked="false"><li>todo</li></ul>');

        $this->assertStringContainsString('<p data-indent="3" style="text-align:center">x</p>', $clean);
        $this->assertStringContainsString('<ul data-check="1"><li data-done="1">done</li></ul>', $clean);
        $this->assertStringContainsString('<ul data-check="1"><li>todo</li></ul>', $clean);
    }

    public function test_pictures_videos_and_tables_cannot_be_used_to_smuggle_things_in(): void
    {
        $evil = '<img src="https://evil.test/x.png"><img src="javascript:alert(1)"><img data-file="../../etc/passwd.jpg">'
            .'<img data-file="shell.php"><div data-youtube="x&quot; onload=&quot;alert(1)"></div><div data-callout="evil">c</div>'
            .'<img src="https://dash.test/images/1766999999_abcdefghij.png">'
            .'<table><tr><td onclick="x()"><script>alert(1)</script>cell<b>bold</b></td></tr></table>';

        $clean = RichText::clean($evil);

        foreach (['evil.test', 'javascript', 'passwd', 'shell.php', 'onload', 'onclick', 'alert', 'data-callout="evil"'] as $needle) {
            $this->assertStringNotContainsStringIgnoringCase($needle, $clean, "found {$needle} in {$clean}");
        }
        $this->assertStringContainsString('<img data-file="1766999999_abcdefghij.png">', $clean);
        $this->assertStringContainsString('<table><tr><td>cellbold</td></tr></table>', $clean);
    }

    public function test_the_size_of_tables_pictures_and_cells_is_limited(): void
    {
        $rows = str_repeat('<tr>'.str_repeat('<td>x</td>', 9).'</tr>', 40);
        $clean = RichText::clean('<table>'.$rows.'</table>');
        $this->assertSame(RichText::MAX_TABLE_ROWS, substr_count($clean, '<tr>'));
        $this->assertSame(RichText::MAX_TABLE_ROWS * RichText::MAX_TABLE_COLUMNS, substr_count($clean, '<td>'));

        $pictures = str_repeat('<img data-file="1766999999_abcdefghij.jpg">', 20);
        $this->assertSame(RichText::MAX_IMAGES, substr_count(RichText::clean($pictures), '<img '));

        $this->assertLessThanOrEqual(RichText::MAX_CELL_LENGTH + 40, strlen(RichText::clean('<table><tr><td>'.str_repeat('a', 900).'</td></tr></table>')));
    }

    public function test_a_text_with_only_a_picture_or_a_divider_is_not_empty(): void
    {
        $this->assertNotSame('', RichText::clean('<img data-file="1766999999_abcdefghij.jpg">'));
        $this->assertNotSame('', RichText::clean('<hr>'));
        $this->assertSame('', RichText::clean('<p><br></p><div data-callout="info"></div>'));
    }

    public function test_the_plain_copy_of_the_advanced_formats_stays_readable(): void
    {
        $html = '<ul data-check="1"><li data-done="1">Done</li><li>To do</li></ul><div data-callout="warning">Wear gloves</div><hr>'
            .'<div data-youtube="dQw4w9WgXcQ"></div><img data-file="1766999999_abcdefghij.jpg" alt="Exit door">'
            .'<table><tr><th>Shift</th><th>Time</th></tr><tr><td>Day</td><td>8-4</td></tr></table><p>m<sup>2</sup></p>';

        $this->assertSame(
            "☑ Done\n☐ To do\n\n⚠️ Wear gloves\n\n— — —\n\n▶ Video: https://www.youtube.com/watch?v=dQw4w9WgXcQ\n\n[Picture: Exit door]\n\nShift | Time\nDay | 8-4\n\nm2",
            RichText::toPlain($html),
        );
    }

    public function test_display_html_gets_picture_addresses_and_video_cards(): void
    {
        $shown = RichText::forDisplay('<img data-file="a_b.jpg" alt="Door"><div data-youtube="dQw4w9WgXcQ"></div>', fn ($name) => 'https://dash.test/images/'.$name);

        $this->assertStringContainsString('<img src="https://dash.test/images/a_b.jpg" data-file="a_b.jpg" alt="Door" loading="lazy">', $shown);
        $this->assertStringContainsString('href="https://www.youtube.com/watch?v=dQw4w9WgXcQ"', $shown);
        $this->assertStringContainsString('https://img.youtube.com/vi/dQw4w9WgXcQ/hqdefault.jpg', $shown);
    }
}
