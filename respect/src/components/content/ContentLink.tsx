import React, { useCallback, useState } from 'react';
import { Alert, Linking, Pressable, StyleSheet, Text } from 'react-native';
import { useTranslation } from 'react-i18next';
import { colors, fontSize, radius, spacing } from '../../theme';

export const isWebLink = (link: string | null | undefined): link is string =>
  !!link && /^https?:\/\//i.test(link.trim());

/** A tappable external link. Failure to open is reported, never thrown. */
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
    <Pressable
      accessibilityRole="link"
      accessibilityLabel={t('openLink')}
      onPress={open}
      disabled={opening}
      style={styles.link}
    >
      <Text style={styles.label}>{t('openLink')}</Text>
      <Text style={styles.url} numberOfLines={2}>
        {url}
      </Text>
    </Pressable>
  );
}

const styles = StyleSheet.create({
  link: {
    minHeight: 44,
    justifyContent: 'center',
    padding: spacing.lg,
    backgroundColor: colors.surface,
    borderRadius: radius.lg,
  },
  label: { color: colors.primary, fontSize: fontSize.body, fontWeight: '600' },
  url: {
    color: colors.textMuted,
    fontSize: fontSize.caption,
    marginTop: spacing.xs,
  },
});
