import type { ImageRequireSource } from 'react-native';

/**
 * The picture shown for content that has none, or whose picture cannot be loaded. They are the same files the
 * dashboard saves as the default (`notice.jpg`, `tips.jpg`, …), bundled so they show even when the server's
 * copy is unreachable.
 */
export const DEFAULT_IMAGES = {
  notice: require('../../assets/images/defaults/notice.jpg'),
  tip: require('../../assets/images/defaults/tip.jpg'),
  training: require('../../assets/images/defaults/training.jpg'),
  quiz: require('../../assets/images/defaults/quiz.jpg'),
  happiness: require('../../assets/images/defaults/happiness.jpg'),
} satisfies Record<string, ImageRequireSource>;
