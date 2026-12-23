import React, { useCallback, useState } from 'react';
import { Alert, Linking, StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import { AppText, Button } from '../ui';
import { colors, radius, spacing, lazyStyles } from '../../theme';

export const isWebLink = (link: string | null | undefined): link is string =>
  !!link && /^https?:\/\//i.test(link.trim());

/** An external link as a rounded block with a big button. Failure to open is reported, never thrown. */
export function ContentLink({ url }: { url: string }) {
  const { t } = useTranslation();
  const [opening, setOpening] = useState(false);

  const open = useCallback(async () => {
    if (opening) {
      return;
    }
    setOpening(true);
    try {
      const target = url.trim();
      if (!(await Linking.canOpenURL(target))) {
        throw new Error('unsupported url');
      }
      await Linking.openURL(target);
    } catch {
      Alert.alert(t('linkOpenFailed'));
    } finally {
      setOpening(false);
    }
  }, [opening, url, t]);

  return (
    <View style={styles.block}>
      <Button
        title={t('openLink')}
        icon="open-in-new"
        onPress={open}
        loading={opening}
      />
      <AppText
        variant="caption"
        color={colors.textMuted}
        numberOfLines={2}
        style={styles.url}
      >
        {url}
      </AppText>
    </View>
  );
}

const styles = lazyStyles(() =>
  StyleSheet.create({
    block: {
      padding: spacing.lg,
      gap: spacing.md,
      backgroundColor: colors.surface,
      borderRadius: radius.xl,
    },
    url: { textAlign: 'center' },
  }),
);
