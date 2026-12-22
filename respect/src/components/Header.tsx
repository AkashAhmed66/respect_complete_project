import React, { useState } from 'react';
import { StyleSheet, View } from 'react-native';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import ImageViewing from 'react-native-image-viewing';
import { useTranslation } from 'react-i18next';
import { useAuth } from '../context/AuthContext';
import { greetingKeyForHour, firstNameOf } from './home/greeting';
import { AppText, Avatar, LanguageChip, PressableScale } from './ui';
import { colors, radius, spacing, lazyStyles } from '../theme';

const AVATAR_SIZE = 60;

/** Home's top row: photo (tap to enlarge), greeting, name, factory and the language chip. */
const Header = ({ onChangeLanguage }: { onChangeLanguage: () => void }) => {
  const { t } = useTranslation();
  const { user } = useAuth();
  const [viewerOpen, setViewerOpen] = useState(false);

  if (!user) {
    return null;
  }
  const photo = user.imageUrl;
  const place = [user.factoryName, user.department].filter(Boolean).join(' · ');
  const avatar = <Avatar uri={photo} name={user.name} size={AVATAR_SIZE} />;

  return (
    <View style={styles.card}>
      <View style={styles.blobBig} />
      <View style={styles.blobSmall} />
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
          <AppText variant="caption" color="rgba(255,255,255,0.8)">
            {t(greetingKeyForHour(new Date().getHours()))}
          </AppText>
          <AppText variant="title" color={colors.white} numberOfLines={1}>
            {firstNameOf(user.name)}
          </AppText>
        </View>
        <LanguageChip onPress={onChangeLanguage} onDark />
      </View>
      {place ? (
        <View style={styles.place}>
          <Icon name="domain" size={18} color={colors.white} />
          <AppText
            variant="label"
            color={colors.white}
            numberOfLines={1}
            style={styles.placeText}
          >
            {place}
          </AppText>
        </View>
      ) : null}
    </View>
  );
};

export default Header;

const styles = lazyStyles(() =>
  StyleSheet.create({
    card: {
      marginHorizontal: spacing.lg,
      marginTop: spacing.md,
      padding: spacing.md,
      borderRadius: radius.xl,
      backgroundColor: colors.primaryDark,
      overflow: 'hidden',
    },
    blobBig: {
      position: 'absolute',
      top: -50,
      right: -30,
      width: 160,
      height: 160,
      borderRadius: 80,
      backgroundColor: 'rgba(255,255,255,0.08)',
    },
    blobSmall: {
      position: 'absolute',
      bottom: -40,
      left: 80,
      width: 100,
      height: 100,
      borderRadius: 50,
      backgroundColor: 'rgba(255,255,255,0.06)',
    },
    row: { flexDirection: 'row', alignItems: 'center' },
    text: { flex: 1, marginHorizontal: spacing.md },
    place: {
      flexDirection: 'row',
      alignItems: 'center',
      alignSelf: 'flex-start',
      marginTop: spacing.md,
      paddingVertical: spacing.xs,
      paddingHorizontal: spacing.md,
      borderRadius: radius.pill,
      backgroundColor: 'rgba(255,255,255,0.16)',
      maxWidth: '100%',
    },
    placeText: { marginStart: spacing.xs, flexShrink: 1 },
  }),
);
