import React from 'react';
import { Image } from 'react-native';
import ReactTestRenderer, { act } from 'react-test-renderer';
import { FeedCard } from '../src/components/ui/FeedCard';
import { DetailHero } from '../src/components/content/DetailHero';
import { DEFAULT_IMAGES } from '../src/components/content/defaultImages';

jest.mock('react-i18next', () => ({
  useTranslation: () => ({ t: (key: string) => key }),
}));
jest.mock('react-native-youtube-iframe', () => 'YoutubeIframe');
jest.mock('react-native-image-viewing', () => 'ImageViewing');
jest.mock('../src/hooks/useRelativeDate', () => ({
  useRelativeDate: () => undefined,
}));

const REMOTE = 'https://example.test/images/photo.jpg';

function render(element: React.ReactElement) {
  let tree!: ReactTestRenderer.ReactTestRenderer;
  act(() => {
    tree = ReactTestRenderer.create(element);
  });
  return tree;
}

const sources = (tree: ReactTestRenderer.ReactTestRenderer) =>
  tree.root.findAllByType(Image).map(image => image.props.source);

describe('content default pictures', () => {
  it('bundles one default picture for every content type', () => {
    expect(Object.keys(DEFAULT_IMAGES).sort()).toEqual(
      ['happiness', 'notice', 'quiz', 'tip', 'training'].sort(),
    );
  });

  describe('FeedCard', () => {
    const card = (imageUri?: string) => (
      <FeedCard
        title="Fire drill"
        imageUri={imageUri}
        fallbackImage={DEFAULT_IMAGES.notice}
        onPress={() => {}}
      />
    );

    it('shows the uploaded picture when there is one', () => {
      expect(sources(render(card(REMOTE)))).toEqual([{ uri: REMOTE }]);
    });

    it('shows the default picture when there is none', () => {
      expect(sources(render(card()))).toEqual([DEFAULT_IMAGES.notice]);
    });

    it('switches to the default picture when the uploaded one fails to load', () => {
      const tree = render(card(REMOTE));
      act(() => {
        tree.root.findByType(Image).props.onError();
      });
      expect(sources(tree)).toEqual([DEFAULT_IMAGES.notice]);
    });

    it('still shows the icon when no default picture is given', () => {
      const tree = render(<FeedCard title="Fire drill" onPress={() => {}} />);
      expect(sources(tree)).toEqual([]);
    });
  });

  describe('DetailHero', () => {
    it('shows the default picture when there is none', () => {
      const tree = render(<DetailHero fallbackImage={DEFAULT_IMAGES.tip} />);
      expect(sources(tree)).toEqual([DEFAULT_IMAGES.tip]);
    });

    it('switches to the default picture when the uploaded one fails to load', () => {
      const tree = render(
        <DetailHero imageUri={REMOTE} fallbackImage={DEFAULT_IMAGES.tip} />,
      );
      expect(sources(tree)).toEqual([{ uri: REMOTE }]);
      act(() => {
        tree.root.findByType(Image).props.onError();
      });
      expect(sources(tree)).toEqual([DEFAULT_IMAGES.tip]);
      expect(tree.root.findByType(Image).props.onError).toBeUndefined();
    });

    it('renders nothing without a picture or a default', () => {
      expect(render(<DetailHero />).toJSON()).toBeNull();
    });
  });
});
