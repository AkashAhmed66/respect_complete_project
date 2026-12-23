import React, { useState } from 'react';
import { Image, StyleSheet, View } from 'react-native';
import type { ImageRequireSource } from 'react-native';
import { useTranslation } from 'react-i18next';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { AppText } from './AppText';
import { NewChip } from './Badge';
import { PressableScale } from './PressableScale';
import { colors, radius, spacing, lazyStyles } from '../../theme';
import { useRelativeDate } from '../../hooks/useRelativeDate';

interface Props {
  imageUri?: string;
  title: string;
  description?: string | null;
  /** Any date string the app holds; shown as "Today", "3 days ago" or the plain date. */
  date?: string;
  /** Not yet opened: bold title, "New" chip and an accent bar. */
  unread?: boolean;
  /** The feature colour (accent bar + fallback icon). */
  accent?: string;
  /** Shown when the item has no picture (or it fails to load) and there is no `fallbackImage`. */
  fallbackIcon?: string;
  /** The content type's default picture, shown when the item has none or it fails to load. */
  fallbackImage?: ImageRequireSource;
  onPress: () => void;
}

/** A row in a content list (notice, tip, training, quiz…): picture, title, one line of detail, when. */
export const FeedCard = React.memo(function FeedCardRow({
  imageUri,
  title,
  description,
  date,
  unread,
  accent = colors.primary,
  fallbackIcon = 'file-document-outline',
  fallbackImage,
  onPress,
}: Props) {
  const { t } = useTranslation();
  const [imageFailed, setImageFailed] = useState(false);
  const when = useRelativeDate(date);
  const accentBar = { backgroundColor: accent };

  return (
    <PressableScale
      accessibilityRole="button"
      accessibilityLabel={unread ? `${t('new')}. ${title}` : title}
      onPress={onPress}
      style={[styles.card, unread && { borderColor: accent }]}
    >
      <View style={unread ? [styles.bar, accentBar] : styles.bar} />
      {imageUri && !imageFailed ? (
        <Image
          style={styles.image}
          source={{ uri: imageUri }}
          onError={() => setImageFailed(true)}
          accessibilityIgnoresInvertColors
        />
      ) : fallbackImage ? (
        <Image
          style={styles.image}
          source={fallbackImage}
          accessibilityIgnoresInvertColors
        />
      ) : (
        <View style={[styles.image, styles.imageFallback]}>
          <Icon name={fallbackIcon} size={32} color={accent} />
        </View>
      )}
      <View style={styles.texts}>
        <AppText
          variant="bodyStrong"
          numberOfLines={2}
          style={unread ? styles.titleUnread : styles.titleRead}
        >
          {title}
        </AppText>
        {description ? (
          <AppText variant="label" color={colors.textMuted} numberOfLines={2}>
            {description}
          </AppText>
        ) : null}
        <View style={styles.meta}>
          {when ? (
            <AppText variant="caption" color={colors.textMuted}>
              {when}
            </AppText>
          ) : null}
          {unread ? <NewChip label={t('new')} /> : null}
        </View>
      </View>
      <Icon
        name="chevron-right"
        size={24}
        color={colors.textSubtle}
        style={styles.chevron}
      />
    </PressableScale>
  );
});

const styles = lazyStyles(() =>
  StyleSheet.create({
    card: {
      flexDirection: 'row',
      alignItems: 'center',
      marginHorizontal: spacing.lg,
      marginVertical: spacing.xs + 2,
      paddingVertical: spacing.md,
      paddingEnd: spacing.sm,
      backgroundColor: colors.surface,
      borderRadius: radius.lg,
      borderWidth: 1.5,
      borderColor: colors.divider,
      overflow: 'hidden',
    },
    bar: {
      width: 5,
      alignSelf: 'stretch',
      marginEnd: spacing.md,
      marginVertical: -spacing.md,
    },
    image: {
      width: 76,
      height: 76,
      borderRadius: radius.md,
      backgroundColor: colors.surfaceSunken,
    },
    imageFallback: { alignItems: 'center', justifyContent: 'center' },
    texts: { flex: 1, marginStart: spacing.md, gap: 2 },
    titleUnread: { fontWeight: '700' },
    titleRead: { fontWeight: '500' },
    meta: {
      flexDirection: 'row',
      alignItems: 'center',
      gap: spacing.sm,
      marginTop: 2,
    },
    chevron: { marginStart: spacing.xs },
  }),
);
