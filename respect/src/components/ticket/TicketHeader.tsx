import React, { useState } from 'react';
import { Image, Pressable, StyleSheet, Text, View } from 'react-native';
import ImageViewing from 'react-native-image-viewing';
import { useTranslation } from 'react-i18next';
import type { Ticket } from '../../types/models';
import { colors, fontSize, radius, spacing } from '../../theme';
import StatusBadge from './StatusBadge';

export default function TicketHeader({ ticket }: { ticket: Ticket }) {
  const { t } = useTranslation();
  const [viewerOpen, setViewerOpen] = useState(false);
  const uri = ticket.imageUrl ?? undefined;

  return (
    <View style={styles.container}>
      {uri ? (
        <>
          <Pressable
            accessibilityRole="imagebutton"
            accessibilityLabel={t('ticketViewImage')}
            onPress={() => setViewerOpen(true)}
          >
            <Image style={styles.image} source={{ uri }} />
          </Pressable>
          <ImageViewing
            images={[{ uri }]}
            imageIndex={0}
            visible={viewerOpen}
            onRequestClose={() => setViewerOpen(false)}
          />
        </>
      ) : null}
      <View style={styles.numberRow}>
        <Text style={styles.number}>
          {t('ticketNumber', { number: ticket.number })}
        </Text>
        <StatusBadge status={ticket.status} />
      </View>
      <Text style={styles.title}>{ticket.title}</Text>
      <Text style={styles.details}>{ticket.details}</Text>
      <Text style={styles.responseHeading}>{t('response')}</Text>
    </View>
  );
}

const card = {
  backgroundColor: colors.surface,
  borderRadius: radius.lg,
  elevation: 3,
  shadowColor: colors.text,
  shadowOpacity: 0.1,
  shadowRadius: 3.5,
} as const;

const styles = StyleSheet.create({
  container: { padding: spacing.sm },
  image: { height: 300, width: '100%', borderRadius: radius.md },
  numberRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginVertical: spacing.xs,
  },
  number: { color: colors.text, fontSize: fontSize.small, fontWeight: 'bold' },
  title: {
    ...card,
    color: colors.text,
    fontSize: 25,
    textAlign: 'center',
    padding: spacing.sm,
    marginBottom: spacing.sm,
  },
  details: {
    ...card,
    color: colors.text,
    fontSize: fontSize.body,
    padding: spacing.md,
  },
  responseHeading: {
    color: colors.text,
    fontSize: fontSize.heading,
    fontWeight: 'bold',
    marginTop: spacing.lg,
  },
});
