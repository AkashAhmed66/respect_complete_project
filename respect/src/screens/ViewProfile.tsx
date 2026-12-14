import React, { useState } from 'react';
import {
  Image,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import ImageViewing from 'react-native-image-viewing';
import { ScreenBackground } from '../components/ui';
import { useCurrentUser } from '../context/AuthContext';
import { colors, fontSize, spacing } from '../theme';
import type { MoreStackParamList } from '../navigation/types';

type Navigation = NativeStackNavigationProp<MoreStackParamList, 'profile'>;

const avatarFallback = require('../assets/images/user555.jpg');

const InfoRow = React.memo(function InfoRowInner({
  label,
  value,
}: {
  label: string;
  value: string | null;
}) {
  return (
    <View style={styles.infoRow}>
      <Text style={styles.label}>{label}</Text>
      <Text style={styles.value}>{value || '-'}</Text>
    </View>
  );
});

export default function ViewProfile() {
  const { t } = useTranslation();
  const navigation = useNavigation<Navigation>();
  const user = useCurrentUser();
  const [viewerVisible, setViewerVisible] = useState(false);
  const uri = user.imageUrl ?? undefined;

  return (
    <ScreenBackground>
      <ScrollView contentContainerStyle={styles.content}>
        <View style={styles.header}>
          <View style={styles.avatarWrap}>
            <Pressable
              onPress={() => uri && setViewerVisible(true)}
              accessibilityRole="imagebutton"
              accessibilityLabel={t('profilePicture')}
            >
              <Image
                source={uri ? { uri } : avatarFallback}
                style={styles.avatar}
              />
            </Pressable>
            <Pressable
              onPress={() => navigation.navigate('changeProfile')}
              style={styles.addPhoto}
              accessibilityRole="button"
              accessibilityLabel={t('selectImage')}
            >
              <Image
                source={require('../assets/images/add-photo.jpg')}
                style={styles.addPhotoImage}
              />
            </Pressable>
          </View>
          <Text style={styles.name}>{user.name}</Text>
          {user.designation ? (
            <Text style={styles.designation}>{user.designation}</Text>
          ) : null}
        </View>

        <View style={styles.info}>
          <InfoRow label={t('email')} value={user.email} />
          <InfoRow label={t('Phone')} value={user.phone} />
          <InfoRow label={t('factoryName')} value={user.factoryName} />
          <InfoRow label={t('department')} value={user.department} />
          <InfoRow label={t('gender')} value={user.gender} />
          <InfoRow label={t('companyId')} value={user.companyId} />
        </View>
      </ScrollView>
      {uri ? (
        <ImageViewing
          images={[{ uri }]}
          imageIndex={0}
          visible={viewerVisible}
          onRequestClose={() => setViewerVisible(false)}
        />
      ) : null}
    </ScreenBackground>
  );
}

const styles = StyleSheet.create({
  content: { alignItems: 'center', paddingBottom: spacing.xl },
  header: { alignItems: 'center', marginVertical: spacing.lg },
  avatarWrap: { width: 100, height: 100 },
  avatar: {
    width: 100,
    height: 100,
    borderRadius: 50,
    borderWidth: 3,
    borderColor: colors.text,
  },
  addPhoto: {
    position: 'absolute',
    top: 65,
    end: -18,
    height: 44,
    width: 44,
    alignItems: 'center',
    justifyContent: 'center',
  },
  addPhotoImage: {
    height: 35,
    width: 35,
    borderRadius: 18,
    borderWidth: 2,
    borderColor: colors.text,
    backgroundColor: colors.background,
  },
  name: {
    fontSize: 24,
    fontWeight: 'bold',
    color: '#333',
    marginTop: spacing.md,
    textAlign: 'center',
  },
  designation: {
    fontSize: fontSize.body,
    color: colors.textMuted,
    marginTop: spacing.xs,
  },
  info: {
    width: '95%',
    backgroundColor: colors.background,
    borderRadius: 10,
    padding: spacing.xl,
    elevation: 3,
  },
  infoRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    paddingVertical: spacing.md,
    borderBottomWidth: 1,
    borderBottomColor: colors.border,
  },
  label: {
    fontSize: fontSize.body,
    color: colors.textMuted,
    fontWeight: '600',
    marginEnd: spacing.md,
  },
  value: { flexShrink: 1, fontSize: fontSize.body, color: '#333' },
});
