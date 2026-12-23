import React from 'react';
import { StyleSheet, View } from 'react-native';
import { useNavigation } from '@react-navigation/native';
import { useTranslation } from 'react-i18next';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { AppText, Button, IconBadge, PressableScale } from '../ui';
import { HomeCard } from './HomeCard';
import StatusChip from '../ticket/StatusChip';
import { SuperAdminChip } from '../content/SuperAdminChip';
import { formatWhen } from '../ticket/formatDate';
import { colors, feature, radius, spacing, lazyStyles } from '../../theme';
import type { Ticket } from '../../types/models';
import type { ServiceNavigation } from './serviceTiles';

/** The worker's grievances at a glance: how many are open, the latest one, and a way to raise a new one. */
export function GrievanceCard({
  openCount,
  latest,
}: {
  openCount: number;
  latest: Ticket | null;
}) {
  const { t, i18n } = useTranslation();
  const stack = useNavigation<ServiceNavigation['stack']>();
  const tabs = useNavigation<ServiceNavigation['tabs']>();

  return (
    <HomeCard>
      <View style={styles.head}>
        <IconBadge
          name="message-alert"
          color={feature.grievance}
          size={40}
          solid={false}
        />
        <AppText variant="heading" style={styles.title}>
          {t('homeYourGrievances')}
        </AppText>
        {openCount > 0 ? (
          <View style={styles.count}>
            <AppText
              variant="caption"
              color={colors.primary}
              style={styles.bold}
            >
              {t('homeOpenCount', { count: openCount })}
            </AppText>
          </View>
        ) : null}
      </View>

      {latest ? (
        <PressableScale
          accessibilityRole="button"
          accessibilityLabel={`${latest.title}. ${latest.number}`}
          onPress={() => stack.navigate('ViewTicketScreen', latest)}
          style={styles.latest}
        >
          <View style={styles.latestText}>
            <AppText variant="bodyStrong" numberOfLines={1}>
              {latest.title}
            </AppText>
            <View style={styles.latestMeta}>
              <StatusChip status={latest.status} />
              {latest.fromSuperAdmin ? <SuperAdminChip /> : null}
              <AppText
                variant="caption"
                color={colors.textMuted}
                numberOfLines={1}
                style={styles.when}
              >
                {[latest.number, formatWhen(latest.createdAt, t, i18n.language)]
                  .filter(Boolean)
                  .join('  ·  ')}
              </AppText>
            </View>
          </View>
          <Icon name="chevron-right" size={24} color={colors.textSubtle} />
        </PressableScale>
      ) : (
        <AppText color={colors.textMuted}>{t('homeNoGrievances')}</AppText>
      )}

      <Button
        title={t('tellUsProblem')}
        icon="message-plus-outline"
        variant="secondary"
        onPress={() => tabs.navigate('Grievances', { screen: 'createTicket' })}
      />
    </HomeCard>
  );
}

const styles = lazyStyles(() =>
  StyleSheet.create({
    head: { flexDirection: 'row', alignItems: 'center', gap: spacing.md },
    title: { flex: 1 },
    count: {
      paddingHorizontal: spacing.md,
      paddingVertical: spacing.xs,
      borderRadius: radius.pill,
      backgroundColor: colors.primarySoft,
    },
    bold: { fontWeight: '700' },
    latest: {
      flexDirection: 'row',
      alignItems: 'center',
      gap: spacing.md,
      padding: spacing.md,
      borderRadius: radius.lg,
      backgroundColor: colors.surfaceSunken,
    },
    latestText: { flex: 1, gap: spacing.xs },
    latestMeta: {
      flexDirection: 'row',
      flexWrap: 'wrap',
      alignItems: 'center',
      gap: spacing.sm,
    },
    when: { flexShrink: 1 },
  }),
);
