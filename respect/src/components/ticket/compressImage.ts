import ImageResizer from 'react-native-image-resizer';

const MAX_DIMENSION = 600;
const TARGET_BYTES = 100 * 1024;
const QUALITIES = [80, 70, 60, 50, 40];

/**
 * Shrink an image towards ~100 KB (at most 5 attempts, lowering JPEG quality each time).
 * Returns the smallest result produced; when resizing fails outright the original URI is returned.
 */
export async function compressImage(uri: string): Promise<string> {
  let best: { uri: string; size: number } | null = null;
  try {
    for (const quality of QUALITIES) {
      const result = await ImageResizer.createResizedImage(
        uri,
        MAX_DIMENSION,
        MAX_DIMENSION,
        'JPEG',
        quality,
        0,
        undefined,
        false,
        { mode: 'contain', onlyScaleDown: true },
      );
      if (!best || result.size < best.size) {
        best = { uri: result.uri, size: result.size };
      }
      if (result.size <= TARGET_BYTES) {
        break;
      }
    }
  } catch (error) {
    if (__DEV__) {
      console.warn('Image compression failed, using the original', error);
    }
  }
  return best ? best.uri : uri;
}
