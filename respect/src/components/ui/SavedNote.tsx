import React from 'react';
import { StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import { Banner } from './Banner';
import { spacing } from '../../theme';

/** Shown above a list that is the saved copy because the phone could not reach the server. */
export function SavedNote({ visible }: { visible: boolean }) {
  const { t } = useTranslation();
  if (!visible) {
    return null;
  }
  return (
    <View style={styles.wrap}>
      <Banner kind="info" message={t('savedContentNote')} />
    </View>
  );
}

const styles = StyleSheet.create({
  wrap: { marginHorizontal: spacing.lg, marginBottom: spacing.md },
});
