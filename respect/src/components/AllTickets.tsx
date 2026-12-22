import React from 'react';
import { I18nManager, StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import type { Ticket } from '../types/models';
import { colors, radius, spacing, lazyStyles } from '../theme';
import { AppText, IconBadge, PressableScale } from './ui';
import StatusChip, { statusLook } from './ticket/StatusChip';
import { SuperAdminChip } from './content/SuperAdminChip';
import { formatWhen } from './ticket/formatDate';

interface Props {
  ticket: Ticket;
  onPress: (ticket: Ticket) => void;
}

/** A flat bordered row: status icon, title, status word, number and when. */
function AllTickets({ ticket, onPress }: Props) {
  const { t, i18n } = useTranslation();
  const look = statusLook(ticket.status);
  const when = formatWhen(ticket.createdAt, t, i18n.language);
  return (
    <PressableScale
      accessibilityRole="button"
      accessibilityLabel={`${ticket.title}. ${ticket.number}`}
      style={styles.card}
      onPress={() => onPress(ticket)}
    >
      <IconBadge name={look.icon} color={look.color} solid={false} />
      <View style={styles.texts}>
        <AppText variant="bodyStrong" numberOfLines={2}>
          {ticket.title}
        </AppText>
        <StatusChip status={ticket.status} />
        {ticket.fromSuperAdmin ? <SuperAdminChip /> : null}
        <AppText variant="caption" color={colors.textMuted} numberOfLines={1}>
          {[ticket.number, when].filter(Boolean).join('  ·  ')}
        </AppText>
      </View>
      <Icon
        name={I18nManager.isRTL ? 'chevron-left' : 'chevron-right'}
        size={24}
        color={colors.textSubtle}
      />
    </PressableScale>
  );
}

export default React.memo(AllTickets);

const styles = lazyStyles(() =>
  StyleSheet.create({
    card: {
      flexDirection: 'row',
      alignItems: 'center',
      marginHorizontal: spacing.lg,
      marginVertical: spacing.xs + 2,
      padding: spacing.md,
      minHeight: 80,
      backgroundColor: colors.surface,
      borderRadius: radius.lg,
      borderWidth: 1.5,
      borderColor: colors.divider,
    },
    texts: { flex: 1, marginHorizontal: spacing.md, gap: spacing.xs },
  }),
);
