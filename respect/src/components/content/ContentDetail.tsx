import React from 'react';
import { ScrollView, StyleSheet, View } from 'react-native';
import type { ImageRequireSource } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { AppText, ScreenBackground, StitchLine } from '../ui';
import { CategoryChip } from './CategoryChip';
import { ContentLink, isWebLink } from './ContentLink';
import { DetailHero } from './DetailHero';
import { DetailMeta } from './DetailMeta';
import { useRelativeDate } from '../../hooks/useRelativeDate';
import { colors, radius, spacing } from '../../theme';
import { getYouTubeVideoId } from '../../utils/youtube';

interface Props {
  title: string;
  description?: string | null;
  author?: string | null;
  imageUri?: string | null;
  /** The content type's default picture, shown when the item has none or it fails to load. */
  fallbackImage?: ImageRequireSource;
  link?: string | null;
  /** Translated category label, when the content has one. */
  category?: string;
  /** When it was published (any date string the app holds). */
  date?: string;
}

/** The layout shared by notice, tip and training details. */
export function ContentDetail({
  title,
  description,
  author,
  imageUri,
  fallbackImage,
  link,
  category,
  date,
}: Props) {
  const insets = useSafeAreaInsets();
  const when = useRelativeDate(date);
  const videoId = getYouTubeVideoId(link);

  return (
    <ScreenBackground>
      <ScrollView
        contentContainerStyle={[
          styles.content,
          { paddingBottom: insets.bottom + spacing.xl },
        ]}
      >
        <DetailHero
          imageUri={imageUri}
          videoId={videoId}
          fallbackImage={fallbackImage}
        />

        <View style={styles.sheet}>
          {category ? <CategoryChip label={category} /> : null}
          <AppText variant="title" accessibilityRole="header">
            {title}
          </AppText>
          <DetailMeta when={when} author={author} />
          <StitchLine />
          {description ? (
            <AppText selectable style={styles.body}>
              {description}
            </AppText>
          ) : null}
        </View>

        {!videoId && isWebLink(link) ? <ContentLink url={link} /> : null}
      </ScrollView>
    </ScreenBackground>
  );
}

const styles = StyleSheet.create({
  content: { padding: spacing.lg, gap: spacing.lg },
  sheet: {
    padding: spacing.xl,
    gap: spacing.md,
    backgroundColor: colors.surface,
    borderRadius: radius.xl,
  },
  // The one place larger reading text is wanted.
  body: { fontSize: 17, lineHeight: 28 },
});
