import React from 'react';
import { StyleSheet, View } from 'react-native';
import { useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { AppText, IconBadge, PressableScale } from '../ui';
import { HomeCard } from './HomeCard';
import type { TodoItem } from './homeLogic';
import { formatApiDate } from '../../utils/date';
import { colors, feature, spacing, lazyStyles } from '../../theme';
import type { HomeStackParamList } from '../../navigation/types';

/** Quizzes and surveys that wait for an answer, the one ending soonest first. */
export function TodoCard({ items }: { items: TodoItem[] }) {
  const { t } = useTranslation();
  const navigation =
    useNavigation<NativeStackNavigationProp<HomeStackParamList, 'home'>>();

  const open = (entry: TodoItem) =>
    entry.kind === 'quiz'
      ? navigation.navigate('viewSurvey', entry.item)
      : navigation.navigate('viewHappySurvey', entry.item);

  return (
    <HomeCard>
      <AppText variant="heading">{t('homeWaiting')}</AppText>
      <View style={styles.list}>
        {items.map((entry, index) => {
          const quiz = entry.kind === 'quiz';
          const ends = entry.item.endsAt
            ? t('homeEnds', {
                date: formatApiDate(entry.item.endsAt).slice(0, 10),
              })
            : t('homeOpenNow');
          return (
            <PressableScale
              key={`${entry.kind}-${entry.item.id}`}
              accessibilityRole="button"
              accessibilityLabel={`${entry.item.title}. ${ends}`}
              onPress={() => open(entry)}
              style={[styles.row, index > 0 && styles.rowLine]}
            >
              <IconBadge
                name={quiz ? 'head-lightbulb' : 'emoticon-happy'}
                color={quiz ? feature.quiz : feature.survey}
                size={44}
                solid={false}
              />
              <View style={styles.texts}>
                <AppText variant="bodyStrong" numberOfLines={1}>
                  {entry.item.title}
                </AppText>
                <AppText
                  variant="caption"
                  color={colors.textMuted}
                  numberOfLines={1}
                >
                  {`${quiz ? t('QuizLearn') : t('survey')} · ${ends}`}
                </AppText>
              </View>
              <Icon name="chevron-right" size={24} color={colors.textSubtle} />
            </PressableScale>
          );
        })}
      </View>
    </HomeCard>
  );
}

const styles = lazyStyles(() =>
  StyleSheet.create({
    list: { marginTop: -spacing.xs },
    row: {
      flexDirection: 'row',
      alignItems: 'center',
      gap: spacing.md,
      paddingVertical: spacing.sm,
    },
    rowLine: { borderTopWidth: 1, borderTopColor: colors.divider },
    texts: { flex: 1 },
  }),
);
