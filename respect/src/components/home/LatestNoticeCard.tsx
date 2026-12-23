import React from 'react';
import { StyleSheet, View } from 'react-native';
import { useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { AppText, NewChip, PressableScale } from '../ui';
import { DEFAULT_IMAGES } from '../content/defaultImages';
import { SuperAdminChip } from '../content/SuperAdminChip';
import { CoverImage } from './CoverImage';
import { HOME_MARGIN } from './HomeCard';
import { useRelativeDate } from '../../hooks/useRelativeDate';
import { colors, feature, radius, spacing, lazyStyles } from '../../theme';
import type { HomeStackParamList } from '../../navigation/types';
import type { Notice } from '../../types/models';

const IMAGE_HEIGHT = 160;

/** The newest notice, big enough to read the start of: picture, title, two lines, when. */
export function LatestNoticeCard({ notice }: { notice: Notice }) {
  const { t } = useTranslation();
  const navigation =
    useNavigation<NativeStackNavigationProp<HomeStackParamList, 'home'>>();
  const when = useRelativeDate(notice.publishedAt);
  const unread = !notice.seen;

  return (
    <PressableScale
      accessibilityRole="button"
      accessibilityLabel={`${t('homeLatestNotice')}. ${notice.title}`}
      onPress={() => navigation.navigate('ViewNoticeScreen', notice)}
      style={styles.card}
    >
      <CoverImage
        uri={notice.imageUrl}
        fallback={DEFAULT_IMAGES.notice}
        height={IMAGE_HEIGHT}
      />
      <View style={styles.body}>
        <View style={styles.chips}>
          {unread ? <NewChip label={t('new')} /> : null}
          {notice.fromSuperAdmin ? <SuperAdminChip /> : null}
        </View>
        <AppText variant="heading" numberOfLines={2}>
          {notice.title}
        </AppText>
        {notice.description ? (
          <AppText variant="body" color={colors.textMuted} numberOfLines={2}>
            {notice.description.replace(/\s+/g, ' ')}
          </AppText>
        ) : null}
        <View style={styles.meta}>
          <Icon name="calendar-blank" size={16} color={colors.textMuted} />
          <AppText variant="caption" color={colors.textMuted}>
            {when ?? ''}
          </AppText>
          {notice.author ? (
            <>
              <Icon name="account-outline" size={16} color={colors.textMuted} />
              <AppText
                variant="caption"
                color={colors.textMuted}
                numberOfLines={1}
                style={styles.author}
              >
                {notice.author}
              </AppText>
            </>
          ) : null}
        </View>
      </View>
    </PressableScale>
  );
}

const styles = lazyStyles(() =>
  StyleSheet.create({
    card: {
      marginHorizontal: HOME_MARGIN,
      overflow: 'hidden',
      backgroundColor: colors.surface,
      borderRadius: radius.xl,
      borderWidth: 1.5,
      borderColor: feature.notice,
    },
    body: { padding: spacing.lg, gap: spacing.sm },
    chips: { flexDirection: 'row', flexWrap: 'wrap', gap: spacing.sm },
    meta: { flexDirection: 'row', alignItems: 'center', gap: spacing.xs },
    author: { flexShrink: 1 },
  }),
);
