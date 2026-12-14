import React, { useState } from 'react';
import { ScrollView, StyleSheet, View } from 'react-native';
import { useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import ImageViewing from 'react-native-image-viewing';
import {
  AppText,
  Avatar,
  Button,
  PressableScale,
  ScreenBackground,
} from '../components/ui';
import { InfoRow } from '../components/profile/InfoRow';
import { MenuGroup } from '../components/profile/MenuGroup';
import { useCurrentUser } from '../context/AuthContext';
import { colors, spacing } from '../theme';
import type { MoreStackParamList } from '../navigation/types';

type Navigation = NativeStackNavigationProp<MoreStackParamList, 'profile'>;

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
          <PressableScale
            onPress={() => uri && setViewerVisible(true)}
            accessibilityRole="imagebutton"
            accessibilityLabel={t('profilePicture')}
          >
            <Avatar uri={uri} name={user.name} size={96} />
          </PressableScale>
          <AppText variant="title" align="center" style={styles.name}>
            {user.name}
          </AppText>
          {user.designation ? (
            <AppText color={colors.textMuted} align="center">
              {user.designation}
            </AppText>
          ) : null}
        </View>

        <MenuGroup>
          <InfoRow icon="email-outline" label={t('email')} value={user.email} />
          <InfoRow icon="phone" label={t('Phone')} value={user.phone} />
          <InfoRow
            icon="domain"
            label={t('factoryName')}
            value={user.factoryName}
          />
          <InfoRow
            icon="briefcase-outline"
            label={t('department')}
            value={user.department}
          />
          <InfoRow
            icon="gender-male-female"
            label={t('gender')}
            value={user.gender}
          />
          <InfoRow
            icon="card-account-details-outline"
            label={t('companyId')}
            value={user.companyId}
          />
        </MenuGroup>

        <View style={styles.actions}>
          <Button
            variant="secondary"
            size="md"
            icon="image-edit-outline"
            title={t('editPhoto')}
            onPress={() => navigation.navigate('changeProfile')}
          />
          <Button
            variant="secondary"
            size="md"
            icon="lock-reset"
            title={t('ChangePass')}
            onPress={() => navigation.navigate('changePassword')}
            style={styles.second}
          />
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
  content: { paddingBottom: spacing.xxl },
  header: { alignItems: 'center', padding: spacing.xl },
  name: { marginTop: spacing.md },
  actions: { margin: spacing.lg },
  second: { marginTop: spacing.md },
});
