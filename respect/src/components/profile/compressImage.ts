import ImageResizer from 'react-native-image-resizer';

const TARGET_BYTES = 100 * 1024;
const MAX_ATTEMPTS = 4;
const START_QUALITY = 80;
const QUALITY_STEP = 15;
const MAX_DIMENSION = 600;

/** Re-encode at decreasing quality until the file is small enough (bounded). */
export async function compressImage(uri: string) {
  let quality = START_QUALITY;
  let result = await ImageResizer.createResizedImage(
    uri,
    MAX_DIMENSION,
    MAX_DIMENSION,
    'JPEG',
    quality,
    0,
  );
  for (
    let attempt = 1;
    attempt < MAX_ATTEMPTS && result.size > TARGET_BYTES;
    attempt++
  ) {
    quality -= QUALITY_STEP;
    result = await ImageResizer.createResizedImage(
      uri,
      MAX_DIMENSION,
      MAX_DIMENSION,
      'JPEG',
      quality,
      0,
    );
  }
  return result;
}
