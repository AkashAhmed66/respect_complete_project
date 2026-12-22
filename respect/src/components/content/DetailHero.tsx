import React, { useState } from 'react';
import { Image, StyleSheet, View, useWindowDimensions } from 'react-native';
import type { ImageRequireSource } from 'react-native';
import YoutubeIframe from 'react-native-youtube-iframe';
import ImageViewing from 'react-native-image-viewing';
import { useTranslation } from 'react-i18next';
import { PressableScale } from '../ui';
import { colors, radius, spacing, lazyStyles } from '../../theme';

interface Props {
  imageUri?: string | null;
  videoId?: string | null;
  /** The content type's default picture, shown when there is no picture or it fails to load. */
  fallbackImage?: ImageRequireSource;
}

const RATIO = 16 / 9;

/**
 * The 16:9 picture or video above a detail. Without a picture (or when it fails to load) it shows the
 * default picture, and renders nothing only when there is no default either.
 */
export function DetailHero({ imageUri, videoId, fallbackImage }: Props) {
  const { t } = useTranslation();
  const { width } = useWindowDimensions();
  const [viewerOpen, setViewerOpen] = useState(false);
  const [failed, setFailed] = useState(false);

  // The detail screen pads by spacing.lg on each side. An explicit height keeps bundled pictures, which
  // carry their own size, in the same 16:9 frame as downloaded ones.
  const frameWidth = width - spacing.lg * 2;
  if (videoId) {
    return (
      <View style={styles.frame}>
        <YoutubeIframe
          width={frameWidth}
          height={frameWidth / RATIO}
          videoId={videoId}
        />
      </View>
    );
  }
  const remote = imageUri && !failed ? { uri: imageUri } : null;
  const source = remote ?? fallbackImage;
  if (!source) {
    return null;
  }
  return (
    <>
      <PressableScale
        accessibilityRole="imagebutton"
        accessibilityLabel={t('enlargeImage')}
        onPress={() => setViewerOpen(true)}
        style={styles.frame}
      >
        <Image
          style={[styles.image, { height: frameWidth / RATIO }]}
          source={source}
          onError={remote ? () => setFailed(true) : undefined}
          accessibilityIgnoresInvertColors
        />
      </PressableScale>
      <ImageViewing
        images={[source]}
        imageIndex={0}
        visible={viewerOpen}
        onRequestClose={() => setViewerOpen(false)}
      />
    </>
  );
}

const styles = lazyStyles(() =>
  StyleSheet.create({
    frame: {
      borderRadius: radius.xl,
      overflow: 'hidden',
      backgroundColor: colors.surfaceSunken,
    },
    image: { width: '100%' },
  }),
);
