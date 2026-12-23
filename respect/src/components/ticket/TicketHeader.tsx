import React, { useState } from 'react';
import { Image, StyleSheet, View } from 'react-native';
import ImageViewing from 'react-native-image-viewing';
import { useTranslation } from 'react-i18next';
import type { Ticket } from '../../types/models';
import { AppText, PressableScale, RichText } from '../ui';
import { colors, radius, spacing, lazyStyles } from '../../theme';
import { formatWhen } from './formatDate';
import StatusChip from './StatusChip';
import { SuperAdminChip } from '../content/SuperAdminChip';

/** A compact summary of the grievance above the conversation. */
export default function TicketHeader({ ticket }: { ticket: Ticket }) {
  const { t, i18n } = useTranslation();
  const [viewerOpen, setViewerOpen] = useState(false);
  const [expanded, setExpanded] = useState(false);
  const uri = ticket.imageUrl ?? undefined;
  const when = formatWhen(ticket.createdAt, t, i18n.language);

  return (
    <View style={styles.card}>
      <View style={styles.top}>
        <View style={styles.texts}>
          <View style={styles.meta}>
            <StatusChip status={ticket.status} />
            {ticket.fromSuperAdmin ? <SuperAdminChip /> : null}
            <AppText variant="caption" color={colors.textMuted}>
              {[ticket.number, when].filter(Boolean).join('  ·  ')}
            </AppText>
          </View>
          <AppText variant="bodyStrong">{ticket.title}</AppText>
        </View>
        {uri ? (
          <>
            <PressableScale
              accessibilityRole="imagebutton"
              accessibilityLabel={t('ticketViewImage')}
              onPress={() => setViewerOpen(true)}
            >
              <Image
                style={styles.thumb}
                source={{ uri }}
                accessibilityIgnoresInvertColors
              />
            </PressableScale>
            <ImageViewing
              images={[{ uri }]}
              imageIndex={0}
              visible={viewerOpen}
              onRequestClose={() => setViewerOpen(false)}
            />
          </>
        ) : null}
      </View>
      {ticket.details ? (
        <PressableScale
          accessibilityRole="button"
          accessibilityLabel={ticket.details}
          accessibilityState={{ expanded }}
          scaleTo={1}
          onPress={() => setExpanded(value => !value)}
        >
          {expanded && ticket.detailsHtml ? (
            <RichText
              html={ticket.detailsHtml}
              fallback={ticket.details}
              color={colors.textMuted}
            />
          ) : (
            <AppText
              color={colors.textMuted}
              numberOfLines={expanded ? undefined : 3}
            >
              {ticket.details}
            </AppText>
          )}
        </PressableScale>
      ) : null}
    </View>
  );
}

const styles = lazyStyles(() =>
  StyleSheet.create({
    card: {
      gap: spacing.md,
      padding: spacing.md,
      marginBottom: spacing.sm,
      backgroundColor: colors.surface,
      borderRadius: radius.lg,
      borderWidth: 1.5,
      borderColor: colors.divider,
    },
    top: { flexDirection: 'row', alignItems: 'flex-start', gap: spacing.md },
    texts: { flex: 1, gap: spacing.xs },
    meta: { gap: spacing.xs },
    thumb: {
      width: 64,
      height: 64,
      borderRadius: radius.md,
      backgroundColor: colors.surfaceSunken,
    },
  }),
);
