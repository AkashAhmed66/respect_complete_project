import {
  looksFormatted,
  parseRichText,
  richTextToPlain,
  scriptText,
  type RichBlock,
} from '../src/utils/richText';

const spansOf = (block: RichBlock) =>
  (block as unknown as { spans: Record<string, unknown>[] }).spans;

describe('formatted text from the dashboard', () => {
  it('reads headings, paragraphs, emphasis, colours, alignment and links', () => {
    const blocks = parseRichText(
      '<h2>Safety</h2><p style="text-align:center">Wear <strong>helmets</strong>, <em>always</em>, <u>please</u> and <s>never</s> skip.</p>' +
        '<p><span style="color:#e60000">Red</span> <span style="background-color:#ffff00">Yellow</span> <a href="https://example.com/a?b=1&amp;c=2" target="_blank" rel="noopener noreferrer">link</a></p>',
    );

    expect(blocks).toHaveLength(3);
    expect(blocks[0]).toMatchObject({
      kind: 'heading',
      spans: [{ text: 'Safety' }],
    });
    expect(blocks[1]).toMatchObject({ kind: 'paragraph', align: 'center' });
    const spans = spansOf(blocks[1]);
    expect(spans.find(s => s.text === 'helmets')?.bold).toBe(true);
    expect(spans.find(s => s.text === 'always')?.italic).toBe(true);
    expect(spans.find(s => s.text === 'please')?.underline).toBe(true);
    expect(spans.find(s => s.text === 'never')?.strike).toBe(true);
    const last = spansOf(blocks[2]);
    expect(last.find(s => s.text === 'Red')?.color).toBe('#e60000');
    expect(last.find(s => s.text === 'Yellow')?.background).toBe('#ffff00');
    expect(last.find(s => s.text === 'link')?.href).toBe(
      'https://example.com/a?b=1&c=2',
    );
  });

  it('reads bulleted, numbered and check lists, and nested ones one level deeper', () => {
    const blocks = parseRichText(
      '<ul><li>One</li><li>Two<ul><li>Inner</li></ul></li></ul><ol><li>A</li><li>B</li></ol>' +
        '<ul data-check="1"><li data-done="1">Done</li><li>Todo</li></ul>',
    );

    expect(blocks).toHaveLength(3);
    expect(blocks[0]).toMatchObject({
      kind: 'list',
      items: [
        { level: 0, marker: 'bullet', spans: [{ text: 'One' }] },
        { level: 0, marker: 'bullet', spans: [{ text: 'Two' }] },
        { level: 1, marker: 'bullet', spans: [{ text: 'Inner' }] },
      ],
    });
    expect(blocks[1]).toMatchObject({
      kind: 'list',
      items: [{ marker: 'ordered' }, { marker: 'ordered' }],
    });
    expect(blocks[2]).toMatchObject({
      kind: 'list',
      items: [
        { marker: 'check', done: true },
        { marker: 'check', done: false },
      ],
    });
  });

  it('keeps the kind of a nested list even when it differs from its parent', () => {
    const blocks = parseRichText('<ul><li>a<ol><li>one</li></ol></li></ul>');

    expect(blocks[0]).toMatchObject({
      items: [
        { level: 0, marker: 'bullet' },
        { level: 1, marker: 'ordered' },
      ],
    });
  });

  it("keeps line breaks, the editor's blank lines and quotes", () => {
    const blocks = parseRichText(
      '<p>one<br>two</p><p><br></p><blockquote>quoted</blockquote>',
    );

    expect(blocks[0]).toMatchObject({
      kind: 'paragraph',
      spans: [{ text: 'one' }, { br: true }, { text: 'two' }],
    });
    expect(blocks[1]).toEqual({
      kind: 'paragraph',
      align: undefined,
      indent: undefined,
      spans: [{ br: true }],
    });
    expect(blocks[2]).toMatchObject({
      kind: 'quote',
      spans: [{ text: 'quoted' }],
    });
  });

  it('reads sizes, sub- and superscript, indents and buttons', () => {
    const blocks = parseRichText(
      '<p data-indent="2">Indented</p><p>m<sup>2</sup> H<sub>2</sub>O <span style="font-size:large;color:#ff0000">big</span></p>' +
        '<p><a href="https://x.test" data-button="1" target="_blank" rel="noopener noreferrer">Open form</a></p>',
    );

    expect(blocks[0]).toMatchObject({ kind: 'paragraph', indent: 2 });
    const spans = spansOf(blocks[1]);
    expect(spans.find(s => s.text === '2')?.script).toBe('super');
    expect(spans.find(s => s.text === '2' && s.script === 'sub')).toBeDefined();
    expect(spans.find(s => s.text === 'big')).toMatchObject({
      size: 'large',
      color: '#ff0000',
    });
    expect(spansOf(blocks[2])[0]).toMatchObject({
      href: 'https://x.test',
      button: true,
    });
  });

  it('reads call-outs, dividers, videos, pictures and tables', () => {
    const blocks = parseRichText(
      '<div data-callout="warning">Wear <strong>gloves</strong></div><hr><div data-youtube="dQw4w9WgXcQ"></div>' +
        '<img src="https://api.test/images/a.jpg" data-file="a.jpg" alt="Exit door">' +
        '<table><tr><th>Shift</th><th>Time</th></tr><tr><td>Day</td><td>8-4</td></tr></table><p>after</p>',
    );

    expect(blocks[0]).toMatchObject({ kind: 'callout', tone: 'warning' });
    expect(spansOf(blocks[0]).find(s => s.text === 'gloves')?.bold).toBe(true);
    expect(blocks[1]).toEqual({ kind: 'divider' });
    expect(blocks[2]).toEqual({ kind: 'video', id: 'dQw4w9WgXcQ' });
    expect(blocks[3]).toEqual({
      kind: 'image',
      src: 'https://api.test/images/a.jpg',
      alt: 'Exit door',
    });
    expect(blocks[4]).toEqual({
      kind: 'table',
      header: true,
      rows: [
        ['Shift', 'Time'],
        ['Day', '8-4'],
      ],
    });
    expect(blocks[5]).toMatchObject({
      kind: 'paragraph',
      spans: [{ text: 'after' }],
    });
  });

  it('never draws anything it does not know: scripts, unsafe links, pictures and colours are dropped', () => {
    const blocks = parseRichText(
      '<p>Hi<script>alert(1)</script> <a href="javascript:alert(1)">bad</a> <span style="color:red;position:fixed">x</span></p>' +
        '<img src="javascript:alert(1)"><img src="file:///etc/passwd"><div data-youtube="x&quot; onload=alert(1)"></div><div data-callout="evil">c</div>',
    );

    expect(JSON.stringify(blocks)).not.toContain('alert');
    const spans = spansOf(blocks[0]);
    expect(spans.find(s => s.text === 'bad')?.href).toBeUndefined();
    expect(spans.find(s => s.text === 'x')?.color).toBeUndefined();
    expect(
      blocks.filter(b => b.kind === 'image' || b.kind === 'video'),
    ).toHaveLength(0);
    expect(blocks.find(b => b.kind === 'callout')).toBeUndefined();
  });

  it('decodes entities and collapses stray whitespace', () => {
    expect(
      richTextToPlain('<p>a &amp; b &lt;c&gt; &#39;d&#39; &nbsp;e</p>'),
    ).toBe("a & b <c> 'd' e");
    expect(richTextToPlain('<p>  spaced \n out  </p>')).toBe('spaced out');
  });

  it('turns formatted text into readable plain text', () => {
    expect(
      richTextToPlain(
        '<h2>Title</h2><p>Line <strong>one</strong></p><ul><li>A</li><li>B</li></ul><ol><li>X</li></ol>' +
          '<ul data-check="1"><li data-done="1">Done</li><li>Todo</li></ul><hr><table><tr><td>a</td><td>b</td></tr></table>',
      ),
    ).toBe(
      'Title\n\nLine one\n\n• A\n• B\n\n1. X\n\n☑ Done\n☐ Todo\n\n— — —\n\na | b',
    );
  });

  it('writes small raised and lowered characters where they exist', () => {
    expect(scriptText('2', 'super')).toBe('²');
    expect(scriptText('2', 'sub')).toBe('₂');
    expect(scriptText('x2', 'super')).toBe('x²');
    expect(scriptText('(n+1)', 'super')).toBe('⁽ⁿ⁺¹⁾');
  });

  it('tells formatted text from plain text, and copes with empty or broken input', () => {
    expect(looksFormatted('<p>Hi</p>')).toBe(true);
    expect(looksFormatted('1 < 2 and 3 > 2')).toBe(false);
    expect(looksFormatted(null)).toBe(false);
    expect(parseRichText(null)).toEqual([]);
    expect(parseRichText('')).toEqual([]);
    expect(() =>
      parseRichText('<p><strong>unclosed <em>tags<ul><li>x'),
    ).not.toThrow();
    expect(() => parseRichText('<table><tr><td>cut off')).not.toThrow();
    expect(parseRichText('plain text only')).toMatchObject([
      { kind: 'paragraph', spans: [{ text: 'plain text only' }] },
    ]);
  });
});
