import React from 'react';
import { Image, StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { AppText, PressableScale } from './ui';
import { TICKET_TOPICS, type TicketTopic } from './ticket/topics';
import { colors, radius, spacing, lazyStyles } from '../theme';

interface Props {
  selected: string;
  onSelect: (topicKey: string) => void;
}

const TopicTile = React.memo(function Tile({
  topic,
  selected,
  onSelect,
}: {
  topic: TicketTopic;
  selected: boolean;
  onSelect: (topicKey: string) => void;
}) {
  const { t } = useTranslation();
  return (
    <PressableScale
      accessibilityRole="button"
      accessibilityLabel={t(topic.key)}
      accessibilityState={{ selected }}
      style={[styles.tile, selected && styles.tileSelected]}
      onPress={() => onSelect(topic.key)}
    >
      <Image
        style={styles.image}
        source={topic.image}
        resizeMode="contain"
        accessibilityIgnoresInvertColors
      />
      <View style={styles.labelBox}>
        <AppText variant="bodyStrong" align="center" numberOfLines={2}>
          {t(topic.key)}
        </AppText>
      </View>
      {selected ? (
        <View style={styles.check}>
          <Icon name="check-bold" size={16} color={colors.onPrimary} />
        </View>
      ) : null}
    </PressableScale>
  );
});

function pairs(list: readonly TicketTopic[]): TicketTopic[][] {
  const rows: TicketTopic[][] = [];
  for (let i = 0; i < list.length; i += 2) {
    rows.push(list.slice(i, i + 2));
  }
  return rows;
}

/** Step 1: big category tiles, two per row. */
export default function ChooseTopic({ selected, onSelect }: Props) {
  return (
    <View style={styles.grid}>
      {pairs(TICKET_TOPICS).map(row => (
        <View key={row[0].key} style={styles.row}>
          {row.map(topic => (
            <TopicTile
              key={topic.key}
              topic={topic}
              selected={topic.key === selected}
              onSelect={onSelect}
            />
          ))}
          {row.length === 1 ? <View style={styles.spacer} /> : null}
        </View>
      ))}
    </View>
  );
}

const styles = lazyStyles(() =>
  StyleSheet.create({
    grid: { gap: spacing.md },
    row: { flexDirection: 'row', gap: spacing.md },
    spacer: { flex: 1 },
    tile: {
      flex: 1,
      minHeight: 140,
      overflow: 'hidden',
      backgroundColor: colors.surface,
      borderRadius: radius.xl,
      borderWidth: 1.5,
      borderColor: colors.divider,
    },
    tileSelected: { borderColor: colors.accent, borderWidth: 3 },
    image: {
      width: '100%',
      height: 96,
      padding: spacing.sm,
      // The pictures are drawn on white, so they sit on white in both schemes.
      backgroundColor: colors.white,
    },
    labelBox: {
      flex: 1,
      minHeight: 52,
      justifyContent: 'center',
      paddingHorizontal: spacing.sm,
      paddingVertical: spacing.xs,
    },
    check: {
      position: 'absolute',
      top: spacing.sm,
      end: spacing.sm,
      width: 26,
      height: 26,
      borderRadius: 13,
      backgroundColor: colors.accent,
      alignItems: 'center',
      justifyContent: 'center',
    },
  }),
);
