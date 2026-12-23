import React from 'react';
import { StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import type { TicketMessage } from '../../types/models';
import { AppText } from '../ui';
import { colors, radius, spacing, lazyStyles } from '../../theme';
import { formatTime } from './formatDate';

interface Props {
  message: TicketMessage;
  /** The message this one replies to, when it is in the loaded list. */
  replyTo?: TicketMessage;
  /** Show the standard "we are addressing your grievance" text instead of the stored one. */
  showAutoReply?: boolean;
}

export const isDeleted = (message: TicketMessage): boolean => message.isDeleted;

function MessageBubble({ message, replyTo, showAutoReply }: Props) {
  const { t, i18n } = useTranslation();
  const fromTeam = message.sender === 'admin';
  const deleted = isDeleted(message);
  const ink = fromTeam ? colors.text : colors.onPrimary;
  const quiet = fromTeam ? colors.textMuted : colors.onPrimary;
  const body = deleted
    ? t('ticketMessageDeleted')
    : showAutoReply
    ? t('contactSoon')
    : message.body ?? '';
  const time = formatTime(message.createdAt, i18n.language);

  return (
    <View
      style={[styles.bubble, fromTeam ? styles.team : styles.mine]}
      accessible
      accessibilityLabel={`${
        fromTeam ? `${t('respectTeam')}. ` : ''
      }${body}. ${time}`}
    >
      {fromTeam ? (
        <View style={styles.sender}>
          <Icon name="shield-account" size={16} color={colors.primary} />
          <AppText variant="caption" color={colors.primary} style={styles.bold}>
            {t('respectTeam')}
          </AppText>
        </View>
      ) : null}
      {replyTo ? (
        <View
          style={[styles.quote, fromTeam ? styles.quoteTeam : styles.quoteMine]}
        >
          <AppText variant="caption" color={quiet} numberOfLines={2}>
            {isDeleted(replyTo)
              ? t('ticketMessageDeleted')
              : replyTo.body ?? ''}
          </AppText>
        </View>
      ) : null}
      <AppText
        color={deleted ? quiet : ink}
        style={deleted ? styles.deleted : undefined}
      >
        {body}
      </AppText>
      <AppText variant="caption" color={quiet} style={styles.meta}>
        {message.editedAt && !deleted ? `${t('ticketEdited')}  ·  ` : ''}
        {time}
      </AppText>
    </View>
  );
}

export default React.memo(MessageBubble);

const styles = lazyStyles(() =>
  StyleSheet.create({
    bubble: {
      paddingHorizontal: spacing.md,
      paddingVertical: spacing.sm,
      marginVertical: spacing.xs,
      borderRadius: radius.lg,
      maxWidth: '82%',
    },
    mine: {
      alignSelf: 'flex-end',
      backgroundColor: colors.primary,
      borderEndEndRadius: spacing.xs,
    },
    team: {
      alignSelf: 'flex-start',
      backgroundColor: colors.surface,
      borderWidth: 1.5,
      borderColor: colors.border,
      borderStartStartRadius: spacing.xs,
    },
    sender: {
      flexDirection: 'row',
      alignItems: 'center',
      gap: spacing.xs,
      marginBottom: spacing.xs,
    },
    bold: { fontWeight: '700' },
    deleted: { fontStyle: 'italic' },
    meta: { alignSelf: 'flex-end', marginTop: spacing.xs },
    quote: {
      borderStartWidth: 3,
      paddingHorizontal: spacing.sm,
      paddingVertical: spacing.xs,
      marginBottom: spacing.sm,
      borderRadius: radius.sm,
    },
    quoteMine: {
      borderStartColor: colors.onPrimary,
      backgroundColor: colors.primaryDark,
    },
    quoteTeam: {
      borderStartColor: colors.primary,
      backgroundColor: colors.surfaceSunken,
    },
  }),
);
