import React from 'react';
import { StyleSheet, Text, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import type { TicketMessage } from '../../types/models';
import { colors, fontSize, radius, spacing } from '../../theme';
import { formatDateTime } from './formatDate';

interface Props {
  message: TicketMessage;
  /** The message this one replies to, when it is in the loaded list. */
  replyTo?: TicketMessage;
  /** Show the standard "we are addressing your grievance" text instead of the stored one. */
  showAutoReply?: boolean;
}

export const isDeleted = (message: TicketMessage): boolean => message.isDeleted;

function MessageBubble({ message, replyTo, showAutoReply }: Props) {
  const { t } = useTranslation();
  const fromAdmin = message.sender === 'admin';
  const deleted = isDeleted(message);
  const body = deleted
    ? t('ticketMessageDeleted')
    : showAutoReply
    ? t('contactSoon')
    : message.body ?? '';

  return (
    <View style={[styles.bubble, fromAdmin ? styles.admin : styles.user]}>
      {replyTo ? (
        <View style={styles.quote}>
          <Text style={styles.quoteText} numberOfLines={2}>
            {isDeleted(replyTo)
              ? t('ticketMessageDeleted')
              : replyTo.body ?? ''}
          </Text>
        </View>
      ) : null}
      <Text style={[styles.text, deleted && styles.deleted]}>{body}</Text>
      <Text style={styles.meta}>
        {formatDateTime(message.createdAt)}
        {message.editedAt && !deleted ? `  ·  ${t('ticketEdited')}` : ''}
      </Text>
    </View>
  );
}

export default React.memo(MessageBubble);

const styles = StyleSheet.create({
  bubble: {
    padding: spacing.md,
    marginVertical: spacing.xs,
    borderRadius: radius.sm,
    maxWidth: '80%',
  },
  admin: { alignSelf: 'flex-start', backgroundColor: '#444446' },
  user: { alignSelf: 'flex-end', backgroundColor: '#4940db' },
  text: { color: colors.background, fontSize: fontSize.small },
  deleted: { fontStyle: 'italic', opacity: 0.7 },
  meta: {
    color: colors.background,
    opacity: 0.7,
    fontSize: 10,
    marginTop: spacing.xs,
    alignSelf: 'flex-end',
  },
  quote: {
    borderStartWidth: 3,
    borderStartColor: colors.background,
    backgroundColor: 'rgba(255,255,255,0.15)',
    paddingHorizontal: spacing.sm,
    paddingVertical: spacing.xs,
    marginBottom: spacing.sm,
    borderRadius: 3,
  },
  quoteText: {
    color: colors.background,
    opacity: 0.85,
    fontSize: fontSize.caption,
  },
});
