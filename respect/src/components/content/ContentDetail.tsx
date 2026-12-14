import React, { useState } from 'react';
import {
  Image,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  View,
  useWindowDimensions,
} from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import YoutubeIframe from 'react-native-youtube-iframe';
import ImageViewing from 'react-native-image-viewing';
import { useTranslation } from 'react-i18next';
import { ScreenBackground } from '../ui';
import { ContentLink, isWebLink } from './ContentLink';
import { colors, fontSize, radius, spacing } from '../../theme';
import { getYouTubeVideoId } from '../../utils/youtube';

interface Props {
  title: string;
  description?: string | null;
  author?: string | null;
  imageUri?: string | null;
  link?: string | null;
  /** Translated category label, when the content has one. */
  category?: string;
}

const VIDEO_RATIO = 9 / 16;

/** The layout shared by notice, tip and training details. */
export function ContentDetail({
  title,
  description,
  author,
  imageUri,
  link,
  category,
}: Props) {
  const { t } = useTranslation();
  const insets = useSafeAreaInsets();
  const { width } = useWindowDimensions();
  const [viewerOpen, setViewerOpen] = useState(false);
  const [imageFailed, setImageFailed] = useState(false);

  const uri = imageUri ?? undefined;
  const videoId = getYouTubeVideoId(link);
  const videoWidth = width - spacing.md * 2;

  return (
    <ScreenBackground>
      <ScrollView
        contentContainerStyle={[
          styles.content,
          { paddingBottom: insets.bottom + spacing.lg },
        ]}
      >
        {videoId ? (
          <View style={styles.video}>
            <YoutubeIframe
              width={videoWidth}
              height={videoWidth * VIDEO_RATIO}
              videoId={videoId}
            />
          </View>
        ) : uri && !imageFailed ? (
          <Pressable
            accessibilityRole="imagebutton"
            accessibilityLabel={t('enlargeImage')}
            onPress={() => setViewerOpen(true)}
          >
            <Image
              style={styles.image}
              source={{ uri }}
              onError={() => setImageFailed(true)}
            />
          </Pressable>
        ) : null}
        {uri ? (
          <ImageViewing
            images={[{ uri }]}
            imageIndex={0}
            visible={viewerOpen}
            onRequestClose={() => setViewerOpen(false)}
          />
        ) : null}

        <View style={styles.card}>
          {category ? <Text style={styles.category}>{category}</Text> : null}
          <Text style={styles.title} accessibilityRole="header">
            {title}
          </Text>
        </View>

        <View style={styles.card}>
          {description ? <Text style={styles.body}>{description}</Text> : null}
          {author ? (
            <Text style={styles.author}>
              {t('from')}, {author}
            </Text>
          ) : null}
        </View>

        {!videoId && isWebLink(link) ? <ContentLink url={link} /> : null}
      </ScrollView>
    </ScreenBackground>
  );
}

const styles = StyleSheet.create({
  content: { padding: spacing.md, gap: spacing.sm },
  image: {
    height: 300,
    width: '100%',
    borderRadius: radius.lg,
    backgroundColor: colors.border,
  },
  video: {
    borderRadius: radius.lg,
    overflow: 'hidden',
    backgroundColor: colors.text,
  },
  card: {
    padding: spacing.lg,
    backgroundColor: colors.surface,
    borderRadius: radius.lg,
  },
  category: {
    color: colors.primary,
    fontSize: fontSize.caption,
    fontWeight: '600',
    textAlign: 'center',
    marginBottom: spacing.xs,
  },
  title: {
    color: colors.text,
    fontSize: fontSize.heading + 2,
    fontWeight: '600',
    textAlign: 'center',
  },
  body: { color: colors.text, fontSize: fontSize.body, lineHeight: 24 },
  author: {
    color: colors.textMuted,
    fontSize: fontSize.body,
    marginTop: spacing.md,
  },
});
