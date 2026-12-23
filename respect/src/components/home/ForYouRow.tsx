import React from 'react';
import { ScrollView, StyleSheet, View } from 'react-native';
import { useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { AppText, PressableScale } from '../ui';
import { DEFAULT_IMAGES } from '../content/defaultImages';
import { CoverImage } from './CoverImage';
import { HOME_MARGIN } from './HomeCard';
import type { ForYouItem } from './homeLogic';
import { useRelativeDate } from '../../hooks/useRelativeDate';
import { colors, feature, radius, spacing, lazyStyles } from '../../theme';
import type { HomeStackParamList } from '../../navigation/types';

const CARD_WIDTH = 248;

function ForYouCard({ entry }: { entry: ForYouItem }) {
  const { t } = useTranslation();
  const navigation =
    useNavigation<NativeStackNavigationProp<HomeStackParamList, 'home'>>();
  const tip = entry.kind === 'tip';
  const accent = tip ? feature.tips : feature.training;
  const label = tip ? t('homeTipLabel') : t('Training');
  const when = useRelativeDate(entry.item.publishedAt);

  return (
    <PressableScale
      accessibilityRole="button"
      accessibilityLabel={`${label}. ${entry.item.title}`}
      onPress={() =>
        entry.kind === 'tip'
          ? navigation.navigate('ViewTipScreen', entry.item)
          : navigation.navigate('ViewTrainingScreen', entry.item)
      }
      style={styles.card}
    >
      <CoverImage
        uri={entry.item.imageUrl}
        fallback={tip ? DEFAULT_IMAGES.tip : DEFAULT_IMAGES.training}
        height={110}
      />
      <View style={styles.body}>
        <View style={[styles.tag, { backgroundColor: accent }]}>
          <Icon
            name={tip ? 'lightbulb-on' : 'school'}
            size={14}
            color={colors.onPrimary}
          />
          <AppText
            variant="caption"
            color={colors.onPrimary}
            style={styles.tagText}
          >
            {label}
          </AppText>
        </View>
        <AppText variant="bodyStrong" numberOfLines={2}>
          {entry.item.title}
        </AppText>
        <AppText variant="caption" color={colors.textMuted}>
          {when ?? ''}
        </AppText>
      </View>
    </PressableScale>
  );
}

/** A side-scrolling row of the newest tips and trainings. */
export function ForYouRow({ items }: { items: ForYouItem[] }) {
  return (
    <ScrollView
      horizontal
      showsHorizontalScrollIndicator={false}
      contentContainerStyle={styles.row}
    >
      {items.map(entry => (
        <ForYouCard key={`${entry.kind}-${entry.item.id}`} entry={entry} />
      ))}
    </ScrollView>
  );
}

const styles = lazyStyles(() =>
  StyleSheet.create({
    row: { gap: spacing.md, paddingHorizontal: HOME_MARGIN },
    card: {
      width: CARD_WIDTH,
      overflow: 'hidden',
      backgroundColor: colors.surface,
      borderRadius: radius.xl,
      borderWidth: 1,
      borderColor: colors.border,
    },
    body: { padding: spacing.md, gap: spacing.xs },
    tag: {
      alignSelf: 'flex-start',
      flexDirection: 'row',
      alignItems: 'center',
      gap: spacing.xs,
      paddingHorizontal: spacing.sm,
      paddingVertical: 2,
      borderRadius: radius.pill,
    },
    tagText: { fontWeight: '700' },
  }),
);
