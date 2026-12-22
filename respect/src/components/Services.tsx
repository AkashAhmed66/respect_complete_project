import React, { useCallback } from 'react';
import { StyleSheet, View } from 'react-native';
import { useNavigation } from '@react-navigation/native';
import { useTranslation } from 'react-i18next';
import { ServiceTileView } from './home/ServiceTileView';
import {
  SERVICE_TILES,
  type ServiceNavigation,
  type ServiceTile,
} from './home/serviceTiles';
import { SectionTitle } from './ui';
import { useNotificationCounts } from '../context/NotificationCountsContext';
import { spacing } from '../theme';

/** "What do you want to do?" and the grid of section tiles. */
const Services = () => {
  const { t } = useTranslation();
  const { counts } = useNotificationCounts();
  const stack = useNavigation<ServiceNavigation['stack']>();
  const tabs = useNavigation<ServiceNavigation['tabs']>();

  const open = useCallback(
    (tile: ServiceTile) => tile.go({ stack, tabs }),
    [stack, tabs],
  );

  return (
    <>
      <SectionTitle title={t('whatToDo')} />
      <View style={styles.grid}>
        {SERVICE_TILES.map(tile => (
          <ServiceTileView
            key={tile.key}
            tile={tile}
            label={t(tile.labelKey)}
            count={counts[tile.badge]}
            onPress={open}
          />
        ))}
      </View>
    </>
  );
};

export default Services;

const styles = StyleSheet.create({
  grid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: spacing.sm,
    paddingHorizontal: spacing.lg,
  },
});
