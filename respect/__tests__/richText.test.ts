import {
  looksFormatted,
  parseRichText,
  richTextToPlain,
} from '../src/utils/richText';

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
    const paragraph = blocks[1];
    expect(paragraph).toMatchObject({ kind: 'paragraph', align: 'center' });
    const spans = (
      paragraph as {
        spans: {
          text?: string;
          bold?: boolean;
          italic?: boolean;
          underline?: boolean;
          strike?: boolean;
        }[];
      }
    ).spans;
    expect(spans.find(s => s.text === 'helmets')?.bold).toBe(true);
    expect(spans.find(s => s.text === 'always')?.italic).toBe(true);
    expect(spans.find(s => s.text === 'please')?.underline).toBe(true);
    expect(spans.find(s => s.text === 'never')?.strike).toBe(true);
    const last = (
      blocks[2] as {
        spans: {
          text?: string;
          color?: string;
          background?: string;
          href?: string;
        }[];
      }
    ).spans;
    expect(last.find(s => s.text === 'Red')?.color).toBe('#e60000');
    expect(last.find(s => s.text === 'Yellow')?.background).toBe('#ffff00');
    expect(last.find(s => s.text === 'link')?.href).toBe(
      'https://example.com/a?b=1&c=2',
    );
  });

  it('reads bulleted and numbered lists, and nested ones one level deeper', () => {
    const blocks = parseRichText(
      '<ul><li>One</li><li>Two<ul><li>Inner</li></ul></li></ul><ol><li>A</li><li>B</li></ol>',
    );

    expect(blocks).toHaveLength(2);
    expect(blocks[0]).toMatchObject({
      kind: 'list',
      ordered: false,
      items: [
        { level: 0, spans: [{ text: 'One' }] },
        { level: 0, spans: [{ text: 'Two' }] },
        { level: 1, spans: [{ text: 'Inner' }] },
      ],
    });
    expect(blocks[1]).toMatchObject({ kind: 'list', ordered: true });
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
      spans: [{ br: true }],
    });
    expect(blocks[2]).toMatchObject({
      kind: 'quote',
      spans: [{ text: 'quoted' }],
    });
  });

  it('never draws anything it does not know: scripts, unsafe links and colours are dropped', () => {
    const blocks = parseRichText(
      '<p>Hi<script>alert(1)</script> <a href="javascript:alert(1)">bad</a> <span style="color:red;position:fixed">x</span><img src="x"></p>',
    );
    const spans = (
      blocks[0] as { spans: { text?: string; href?: string; color?: string }[] }
    ).spans;

    expect(JSON.stringify(blocks)).not.toContain('alert');
    expect(spans.find(s => s.text === 'bad')?.href).toBeUndefined();
    expect(spans.find(s => s.text === 'x')?.color).toBeUndefined();
  });

  it('decodes entities and collapses stray whitespace', () => {
    expect(
      richTextToPlain('<p>a &amp; b &lt;c&gt; &#39;d&#39; &nbsp;e</p>'),
    ).toBe("a & b <c> 'd'  e".replace('  ', ' '));
    expect(richTextToPlain('<p>  spaced \n out  </p>')).toBe('spaced out');
  });

  it('turns formatted text into readable plain text', () => {
    expect(
      richTextToPlain(
        '<h2>Title</h2><p>Line <strong>one</strong></p><ul><li>A</li><li>B</li></ul><ol><li>X</li></ol>',
      ),
    ).toBe('Title\n\nLine one\n\n• A\n• B\n\n1. X');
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
    expect(parseRichText('plain text only')).toMatchObject([
      { kind: 'paragraph', spans: [{ text: 'plain text only' }] },
    ]);
  });
});
