import React from 'react';
import { Linking, Text, View } from 'react-native';
import ReactTestRenderer, { act } from 'react-test-renderer';
import { RichText } from '../src/components/ui/RichText';

jest.mock('react-native-image-viewing', () => 'ImageViewing');
jest.mock('react-native-vector-icons/MaterialCommunityIcons', () => 'Icon');
jest.mock('react-i18next', () => ({
  useTranslation: () => ({ t: (key: string) => key }),
}));

function render(element: React.ReactElement) {
  let tree!: ReactTestRenderer.ReactTestRenderer;
  act(() => {
    tree = ReactTestRenderer.create(element);
  });
  return tree;
}

const text = (tree: ReactTestRenderer.ReactTestRenderer) =>
  tree.root
    .findAllByType(Text)
    .map(node =>
      [node.props.children]
        .flat(5)
        .filter(c => typeof c === 'string')
        .join(''),
    )
    .filter(Boolean);

describe('RichText', () => {
  it('draws the formatted text: heading, emphasis, lists', () => {
    const tree = render(
      <RichText html="<h2>Safety</h2><p>Wear <strong>helmets</strong>.</p><ul><li>One</li><li>Two</li></ul><ol><li>First</li></ol>" />,
    );
    const words = text(tree);

    expect(words).toEqual(
      expect.arrayContaining([
        'Safety',
        'helmets',
        'One',
        'Two',
        'First',
        '•',
        '1.',
      ]),
    );
    const bold = tree.root
      .findAllByType(Text)
      .find(n => n.props.children === 'helmets');
    expect(JSON.stringify(bold?.props.style)).toContain('700');
    expect(
      tree.root.findAll(n => n.props.accessibilityRole === 'header').length,
    ).toBeGreaterThan(0);
  });

  it('shows the plain text when there is no formatted version', () => {
    expect(
      text(render(<RichText html={null} fallback="Plain words" />)),
    ).toEqual(['Plain words']);
    expect(text(render(<RichText html="Just text, no tags" />))).toEqual([
      'Just text, no tags',
    ]);
    expect(
      render(<RichText html={null} fallback={null} />).toJSON(),
    ).toBeNull();
  });

  it('opens safe links and ignores unsafe ones', async () => {
    const canOpen = jest.spyOn(Linking, 'canOpenURL').mockResolvedValue(true);
    const open = jest.spyOn(Linking, 'openURL').mockResolvedValue(undefined);
    const tree = render(
      <RichText html='<p><a href="https://example.com/x">site</a> <a href="javascript:alert(1)">bad</a></p>' />,
    );
    const link = tree.root
      .findAllByType(Text)
      .find(n => n.props.children === 'site');
    const bad = tree.root
      .findAllByType(Text)
      .find(n => n.props.children === 'bad');

    expect(bad?.props.onPress).toBeUndefined();
    await act(async () => {
      link?.props.onPress();
    });
    expect(canOpen).toHaveBeenCalledWith('https://example.com/x');
    expect(open).toHaveBeenCalledWith('https://example.com/x');
  });

  it('draws call-outs, tables, checklists, dividers, videos and pictures', () => {
    const tree = render(
      <RichText html='<div data-callout="warning">Wear gloves</div><div data-callout="warning">And goggles</div><table><tr><th>Shift</th><th>Time</th></tr><tr><td>Day</td><td>8-4</td></tr></table><ul data-check="1"><li data-done="1">Done</li><li>Todo</li></ul><hr><div data-youtube="dQw4w9WgXcQ"></div><img src="https://api.test/images/a.jpg" alt="Exit door"><p>m<sup>2</sup></p>' />,
    );
    const words = text(tree);

    expect(words).toEqual(
      expect.arrayContaining([
        'Wear gloves',
        'And goggles',
        'Shift',
        'Time',
        'Day',
        '8-4',
        'Done',
        'Todo',
        'm',
        '²',
      ]),
    );
    // The two warnings share one box.
    expect(
      tree.root.findAll(
        n =>
          n.type === View &&
          n.props.style &&
          JSON.stringify(n.props.style).includes('borderLeftWidth":4'),
      ),
    ).toHaveLength(1);
    expect(
      tree.root.findAll(n => n.props.accessibilityLabel === 'playVideo').length,
    ).toBeGreaterThan(0);
    expect(
      tree.root.findAll(n => n.props.accessibilityLabel === 'Exit door').length,
    ).toBeGreaterThan(0);
  });

  it('draws a line of nothing but a button link as a button that opens the link', async () => {
    const canOpen = jest.spyOn(Linking, 'canOpenURL').mockResolvedValue(true);
    const open = jest.spyOn(Linking, 'openURL').mockResolvedValue(undefined);
    const tree = render(
      <RichText html='<p><a href="https://x.test/form" data-button="1">Open the form</a></p>' />,
    );

    expect(text(tree)).toContain('Open the form');
    const press = tree.root.findAll(
      n =>
        typeof n.props.onPress === 'function' &&
        n.props.accessibilityRole === 'button',
    );
    expect(press.length).toBeGreaterThan(0);
    await act(async () => {
      press[0].props.onPress();
    });
    expect(canOpen).toHaveBeenCalledWith('https://x.test/form');
    expect(open).toHaveBeenCalledWith('https://x.test/form');
  });
});
