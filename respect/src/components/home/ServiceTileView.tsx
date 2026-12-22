import React from 'react';
import { StyleSheet, View } from 'react-native';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { AppText, Badge, PressableScale } from '../ui';
import { colors, radius, spacing, lazyStyles } from '../../theme';
import type { ServiceTile } from './serviceTiles';

interface Props {
  tile: ServiceTile;
  label: string;
  count: number;
  onPress: (tile: ServiceTile) => void;
}

const ICON_SIZE = 26;
const ICON_CIRCLE = 44;
/** A white veil so the icon stays legible on every feature colour. */
const ICON_VEIL = 'rgba(255, 255, 255, 0.22)';

export const ServiceTileView = React.memo(function TileView({
  tile,
  label,
  count,
  onPress,
}: Props) {
  return (
    <PressableScale
      haptic
      accessibilityRole="button"
      accessibilityLabel={count > 0 ? `${label}, ${count}` : label}
      onPress={() => onPress(tile)}
      style={[styles.tile, { backgroundColor: tile.color }]}
    >
      <View style={styles.iconCircle}>
        <Icon name={tile.icon} size={ICON_SIZE} color={colors.onPrimary} />
      </View>
      <AppText
        variant="label"
        color={colors.onPrimary}
        numberOfLines={2}
        style={styles.label}
      >
        {label}
      </AppText>
      {count > 0 ? (
        <View style={styles.badge}>
          <View style={styles.badgeRing}>
            <Badge count={count} />
          </View>
        </View>
      ) : null}
    </PressableScale>
  );
});

const styles = lazyStyles(() =>
  StyleSheet.create({
    tile: {
      flexBasis: '30%',
      flexGrow: 1,
      minHeight: 104,
      justifyContent: 'space-between',
      padding: spacing.md,
      borderRadius: radius.xl,
    },
    label: { fontWeight: '700' },
    iconCircle: {
      width: ICON_CIRCLE,
      height: ICON_CIRCLE,
      borderRadius: ICON_CIRCLE / 2,
      marginBottom: spacing.xs,
      alignItems: 'center',
      justifyContent: 'center',
      backgroundColor: ICON_VEIL,
    },
    badge: { position: 'absolute', top: spacing.sm, end: spacing.sm },
    // A white ring keeps the red badge visible on the red grievance tile.
    badgeRing: {
      padding: 2,
      borderRadius: radius.pill,
      backgroundColor: colors.surface,
    },
  }),
);
