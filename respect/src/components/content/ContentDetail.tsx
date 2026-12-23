import React from 'react';
import { ScrollView, StyleSheet, View } from 'react-native';
import type { ImageRequireSource } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { AppText, RichText, ScreenBackground, StitchLine } from '../ui';
import { CategoryChip } from './CategoryChip';
import { SuperAdminChip } from './SuperAdminChip';
import { ContentLink, isWebLink } from './ContentLink';
import { DetailHero } from './DetailHero';
import { DetailMeta } from './DetailMeta';
import { useRelativeDate } from '../../hooks/useRelativeDate';
import { colors, radius, spacing, lazyStyles } from '../../theme';
import { getYouTubeVideoId } from '../../utils/youtube';

// The one place larger reading text is wanted.
const BODY = { fontSize: 17, lineHeight: 28 } as const;

interface Props {
  title: string;
  description?: string | null;
  /** The description with its formatting; shown instead of `description` when present. */
  descriptionHtml?: string | null;
  author?: string | null;
  imageUri?: string | null;
  /** The content type's default picture, shown when the item has none or it fails to load. */
  fallbackImage?: ImageRequireSource;
  link?: string | null;
  /** Translated category label, when the content has one. */
  category?: string;
  /** When it was published (any date string the app holds). */
  date?: string;
  /** Posted by the Super Admin. */
  fromSuperAdmin?: boolean;
}

/** The layout shared by notice, tip and training details. */
export function ContentDetail({
  title,
  description,
  descriptionHtml,
  author,
  imageUri,
  fallbackImage,
  link,
  category,
  date,
  fromSuperAdmin,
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
          {fromSuperAdmin ? <SuperAdminChip /> : null}
          {category ? <CategoryChip label={category} /> : null}
          <AppText variant="title" accessibilityRole="header">
            {title}
          </AppText>
          <DetailMeta when={when} author={author} />
          <StitchLine />
          {description || descriptionHtml ? (
            <RichText
              selectable
              html={descriptionHtml}
              fallback={description}
              size={BODY.fontSize}
              lineHeight={BODY.lineHeight}
            />
          ) : null}
        </View>

        {!videoId && isWebLink(link) ? <ContentLink url={link} /> : null}
      </ScrollView>
    </ScreenBackground>
  );
}

const styles = lazyStyles(() =>
  StyleSheet.create({
    content: { padding: spacing.lg, gap: spacing.lg },
    sheet: {
      padding: spacing.xl,
      gap: spacing.md,
      backgroundColor: colors.surface,
      borderRadius: radius.xl,
    },
  }),
);
