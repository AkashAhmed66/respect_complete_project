import React, { useState } from 'react';
import { Image, Pressable, StyleSheet, Text, View } from 'react-native';
import ImageViewing from 'react-native-image-viewing';
import { useTranslation } from 'react-i18next';
import { useAuth } from '../context/AuthContext';
import { colors, fontSize, spacing } from '../theme';

const AVATAR_SIZE = 180;

/** The signed-in user's photo (tap to enlarge), name and factory. */
const avatarFallback = require('../assets/images/user555.jpg');

const Header = () => {
  const { t } = useTranslation();
  const { user } = useAuth();
  const [viewerOpen, setViewerOpen] = useState(false);
  const [photoFailed, setPhotoFailed] = useState(false);

  if (!user) {
    return null;
  }
  const photo = user.imageUrl ?? undefined;

  return (
    <View style={styles.container}>
      {photo && !photoFailed ? (
        <>
          <Pressable
            accessibilityRole="imagebutton"
            accessibilityLabel={t('enlargeProfilePhoto')}
            onPress={() => setViewerOpen(true)}
          >
            <Image
              style={styles.avatar}
              source={{ uri: photo }}
              onError={() => setPhotoFailed(true)}
            />
          </Pressable>
          <ImageViewing
            images={[{ uri: photo }]}
            imageIndex={0}
            visible={viewerOpen}
            onRequestClose={() => setViewerOpen(false)}
          />
        </>
      ) : (
        <Image
          style={styles.avatar}
          source={avatarFallback}
          accessibilityIgnoresInvertColors
        />
      )}
      <Text style={styles.name}>{user.name}</Text>
      {user.factoryName ? (
        <Text style={styles.factory}>{user.factoryName}</Text>
      ) : null}
    </View>
  );
};

export default Header;

const styles = StyleSheet.create({
  container: {
    marginHorizontal: spacing.xl,
    marginBottom: spacing.sm,
    alignItems: 'flex-start',
  },
  avatar: {
    height: AVATAR_SIZE,
    width: AVATAR_SIZE,
    borderRadius: AVATAR_SIZE / 2,
    borderWidth: 3,
    borderColor: colors.text,
  },
  name: {
    marginTop: spacing.lg,
    color: colors.text,
    fontSize: fontSize.title,
    fontWeight: 'bold',
  },
  factory: { color: colors.text, fontSize: fontSize.body },
});
