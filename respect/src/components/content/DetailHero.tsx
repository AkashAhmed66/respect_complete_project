import React, { useState } from 'react';
import { Image, StyleSheet, View, useWindowDimensions } from 'react-native';
import YoutubeIframe from 'react-native-youtube-iframe';
import ImageViewing from 'react-native-image-viewing';
import { useTranslation } from 'react-i18next';
import { PressableScale } from '../ui';
import { colors, radius, spacing } from '../../theme';

interface Props {
  imageUri?: string | null;
  videoId?: string | null;
}

const RATIO = 16 / 9;

/** The 16:9 picture or video above a detail; renders nothing when there is neither. */
export function DetailHero({ imageUri, videoId }: Props) {
  const { t } = useTranslation();
  const { width } = useWindowDimensions();
  const [viewerOpen, setViewerOpen] = useState(false);
  const [failed, setFailed] = useState(false);

  if (videoId) {
    const videoWidth = width - spacing.lg * 2;
    return (
      <View style={styles.frame}>
        <YoutubeIframe
          width={videoWidth}
          height={videoWidth / RATIO}
          videoId={videoId}
        />
      </View>
    );
  }
  if (!imageUri || failed) {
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
          style={styles.image}
          source={{ uri: imageUri }}
          onError={() => setFailed(true)}
          accessibilityIgnoresInvertColors
        />
      </PressableScale>
      <ImageViewing
        images={[{ uri: imageUri }]}
        imageIndex={0}
        visible={viewerOpen}
        onRequestClose={() => setViewerOpen(false)}
      />
    </>
  );
}

const styles = StyleSheet.create({
  frame: {
    borderRadius: radius.xl,
    overflow: 'hidden',
    backgroundColor: colors.surfaceSunken,
  },
  image: { width: '100%', aspectRatio: RATIO },
});
