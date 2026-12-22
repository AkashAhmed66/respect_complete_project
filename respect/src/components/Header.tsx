import React, { useState } from 'react';
import { StyleSheet, View } from 'react-native';
import ImageViewing from 'react-native-image-viewing';
import { useTranslation } from 'react-i18next';
import { useAuth } from '../context/AuthContext';
import { greetingKeyForHour, firstNameOf } from './home/greeting';
import { AppText, Avatar, LanguageChip, PressableScale } from './ui';
import { colors, spacing } from '../theme';

const AVATAR_SIZE = 52;

/** Home's top row: photo (tap to enlarge), greeting, name, factory and the language chip. */
const Header = ({ onChangeLanguage }: { onChangeLanguage: () => void }) => {
  const { t } = useTranslation();
  const { user } = useAuth();
  const [viewerOpen, setViewerOpen] = useState(false);

  if (!user) {
    return null;
  }
  const photo = user.imageUrl;
  const avatar = <Avatar uri={photo} name={user.name} size={AVATAR_SIZE} />;

  return (
    <View style={styles.row}>
      {photo ? (
        <>
          <PressableScale
            accessibilityRole="imagebutton"
            accessibilityLabel={t('enlargeProfilePhoto')}
            onPress={() => setViewerOpen(true)}
          >
            {avatar}
          </PressableScale>
          <ImageViewing
            images={[{ uri: photo }]}
            imageIndex={0}
            visible={viewerOpen}
            onRequestClose={() => setViewerOpen(false)}
          />
        </>
      ) : (
        avatar
      )}
      <View style={styles.text}>
        <AppText variant="caption" color={colors.textMuted}>
          {t(greetingKeyForHour(new Date().getHours()))}
        </AppText>
        <AppText variant="title" numberOfLines={1}>
          {firstNameOf(user.name)}
        </AppText>
        {user.factoryName || user.department ? (
          <AppText variant="label" color={colors.textMuted} numberOfLines={1}>
            {[user.factoryName, user.department].filter(Boolean).join(' · ')}
          </AppText>
        ) : null}
      </View>
      <LanguageChip onPress={onChangeLanguage} />
    </View>
  );
};

export default Header;

const styles = StyleSheet.create({
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingHorizontal: spacing.lg,
    paddingTop: spacing.md,
  },
  text: { flex: 1, marginHorizontal: spacing.md },
});
