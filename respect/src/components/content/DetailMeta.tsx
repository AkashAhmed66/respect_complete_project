import React from 'react';
import { StyleSheet, View } from 'react-native';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { AppText } from '../ui';
import { colors, spacing } from '../../theme';

interface Props {
  /** Already-formatted relative date. */
  when?: string;
  author?: string | null;
}

function MetaItem({ icon, text }: { icon: string; text: string }) {
  return (
    <View style={styles.item}>
      <Icon name={icon} size={18} color={colors.textMuted} />
      <AppText variant="label" color={colors.textMuted} style={styles.text}>
        {text}
      </AppText>
    </View>
  );
}

/** When and by whom, as two small icon + word pairs. */
export function DetailMeta({ when, author }: Props) {
  if (!when && !author) {
    return null;
  }
  return (
    <View style={styles.row}>
      {when ? <MetaItem icon="calendar-blank" text={when} /> : null}
      {author ? <MetaItem icon="account-outline" text={author} /> : null}
    </View>
  );
}

const styles = StyleSheet.create({
  row: { flexDirection: 'row', flexWrap: 'wrap', gap: spacing.md },
  item: { flexDirection: 'row', alignItems: 'center', gap: spacing.xs },
  text: { flexShrink: 1 },
});
