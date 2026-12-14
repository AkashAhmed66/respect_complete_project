import React from 'react';
import { Image, Pressable, StyleSheet, Text, View } from 'react-native';
import { colors, fontSize, radius, spacing } from '../../theme';
import type { ServiceTile } from './serviceTiles';

interface Props {
  tile: ServiceTile;
  label: string;
  count: number;
  onPress: (tile: ServiceTile) => void;
}

const MAX_BADGE = 99;

export const ServiceTileView = React.memo(function TileView({
  tile,
  label,
  count,
  onPress,
}: Props) {
  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={count > 0 ? `${label}, ${count}` : label}
      onPress={() => onPress(tile)}
      style={[styles.tile, { backgroundColor: tile.color }]}
    >
      {count > 0 ? (
        <View style={styles.badge}>
          <Text style={styles.badgeText}>
            {count > MAX_BADGE ? `${MAX_BADGE}+` : count}
          </Text>
        </View>
      ) : null}
      <View style={styles.imageBox}>
        <Image source={tile.image} style={styles.image} />
      </View>
      <Text style={styles.label} numberOfLines={2}>
        {label}
      </Text>
    </Pressable>
  );
});

const styles = StyleSheet.create({
  tile: {
    flexBasis: '45%',
    flexGrow: 1,
    minHeight: 85,
    flexDirection: 'row',
    alignItems: 'center',
    padding: spacing.md,
    borderRadius: radius.md,
    elevation: 4,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 1 },
    shadowOpacity: 0.3,
    shadowRadius: 2,
  },
  imageBox: {
    width: 55,
    height: 55,
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: colors.background,
    borderRadius: radius.sm,
  },
  image: { width: 50, height: 50 },
  label: {
    flex: 1,
    padding: spacing.sm,
    color: colors.background,
    fontSize: fontSize.body,
    fontWeight: 'bold',
  },
  badge: {
    position: 'absolute',
    top: -10,
    end: -10,
    zIndex: 1,
    minWidth: 24,
    paddingHorizontal: spacing.sm - 2,
    paddingVertical: 2,
    borderRadius: 12,
    backgroundColor: colors.danger,
    alignItems: 'center',
  },
  badgeText: {
    color: colors.background,
    fontSize: fontSize.caption,
    fontWeight: 'bold',
  },
});
