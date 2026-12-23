import React from 'react';
import { StyleSheet, View } from 'react-native';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { colors } from '../../theme';

interface Props {
  name: string;
  /** The feature / status colour. */
  color: string;
  size?: number;
  /** Solid (white icon on colour) or soft (coloured icon on a tint). */
  solid?: boolean;
}

/** A round icon in the feature's colour – the visual "word" for a feature. */
export function IconBadge({ name, color, size = 48, solid = true }: Props) {
  return (
    <View
      accessibilityElementsHidden
      importantForAccessibility="no-hide-descendants"
      style={[
        styles.circle,
        {
          width: size,
          height: size,
          borderRadius: size / 2,
          backgroundColor: solid ? color : `${color}1F`,
        },
      ]}
    >
      <Icon
        name={name}
        size={size * 0.54}
        color={solid ? colors.white : color}
      />
    </View>
  );
}

const styles = StyleSheet.create({
  circle: { alignItems: 'center', justifyContent: 'center' },
});
