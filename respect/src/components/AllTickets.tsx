import React from 'react';
import { Image, Pressable, StyleSheet, Text, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import type { Ticket } from '../types/models';
import { colors, fontSize, radius, spacing } from '../theme';
import StatusBadge from './ticket/StatusBadge';
import { formatDateTime } from './ticket/formatDate';

interface Props {
  ticket: Ticket;
  onPress: (ticket: Ticket) => void;
}

function AllTickets({ ticket, onPress }: Props) {
  const { t } = useTranslation();
  const uri = ticket.imageUrl ?? undefined;
  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={`${ticket.title} ${ticket.number}`.trim()}
      style={styles.card}
      onPress={() => onPress(ticket)}
    >
      {uri ? (
        <Image style={styles.image} source={{ uri }} />
      ) : (
        <View style={styles.image} />
      )}
      <View style={styles.texts}>
        <Text style={styles.title} numberOfLines={1}>
          {ticket.title}
        </Text>
        {ticket.topic ? (
          <Text style={styles.meta} numberOfLines={1}>
            {t(ticket.topic)}
          </Text>
        ) : null}
        <Text style={styles.meta}>{formatDateTime(ticket.createdAt)}</Text>
        <StatusBadge status={ticket.status} />
      </View>
      <Text style={styles.number}>{ticket.number}</Text>
    </Pressable>
  );
}

export default React.memo(AllTickets);

const styles = StyleSheet.create({
  card: {
    flexDirection: 'row',
    minHeight: 80,
    marginVertical: spacing.xs,
    padding: spacing.xs,
    backgroundColor: colors.surface,
    borderRadius: radius.lg,
    elevation: 3,
    shadowColor: colors.text,
    shadowOpacity: 0.1,
    shadowRadius: 3.5,
  },
  image: {
    width: 90,
    borderRadius: radius.lg,
    backgroundColor: colors.border,
  },
  texts: {
    flex: 1,
    marginStart: spacing.sm,
    paddingEnd: spacing.sm,
    justifyContent: 'center',
  },
  title: { color: colors.text, fontSize: fontSize.body, fontWeight: 'bold' },
  meta: { color: colors.textMuted, fontSize: fontSize.caption },
  number: {
    position: 'absolute',
    bottom: spacing.xs,
    end: spacing.sm,
    color: colors.textMuted,
    fontSize: fontSize.caption,
  },
});
