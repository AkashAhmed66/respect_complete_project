import React, { useCallback, useEffect, useRef, useState } from 'react';
import { Platform, ScrollView, StyleSheet, View } from 'react-native';
import DocumentPicker, { isCancel, types } from 'react-native-document-picker';
import { useTranslation } from 'react-i18next';
import { Avatar, Banner, Button, ScreenBackground } from '../components/ui';
import { compressImage } from '../components/profile/compressImage';
import { meApi, toApiError } from '../api';
import { useCurrentUser, useAuth } from '../context/AuthContext';
import { spacing } from '../theme';

interface PickedImage {
  uri: string;
  name: string;
}

type Status =
  | { kind: 'idle' }
  | { kind: 'uploading' }
  | { kind: 'success' }
  | { kind: 'error'; message: string };

export default function ChangeProfile() {
  const { t } = useTranslation();
  const user = useCurrentUser();
  const { updateUser } = useAuth();
  const [image, setImage] = useState<PickedImage | null>(null);
  const [status, setStatus] = useState<Status>({ kind: 'idle' });
  const mounted = useRef(true);

  useEffect(() => {
    mounted.current = true;
    return () => {
      mounted.current = false;
    };
  }, []);

  const pick = useCallback(async () => {
    try {
      const picked = await DocumentPicker.pickSingle({ type: [types.images] });
      setImage({ uri: picked.uri, name: picked.name ?? 'profile.jpg' });
      setStatus({ kind: 'idle' });
    } catch (e) {
      if (!isCancel(e)) {
        setStatus({ kind: 'error', message: t('errorLoading') });
      }
    }
  }, [t]);

  const upload = useCallback(async () => {
    if (!image) {
      setStatus({ kind: 'error', message: t('pleaseImage') });
      return;
    }
    setStatus({ kind: 'uploading' });
    try {
      const resized = await compressImage(image.uri);
      const updated = await meApi.changeProfilePicture({
        uri:
          Platform.OS === 'ios'
            ? resized.uri.replace('file://', '')
            : resized.uri,
        name: image.name,
        type: 'image/jpeg',
      });
      await updateUser({ imageUrl: updated.imageUrl });
      if (mounted.current) {
        setImage(null);
        setStatus({ kind: 'success' });
      }
    } catch (e) {
      if (mounted.current) {
        const { kind } = toApiError(e);
        setStatus({
          kind: 'error',
          message: t(
            kind === 'network'
              ? 'networkError'
              : kind === 'rateLimited'
              ? 'tooManyAttempts'
              : 'errorLoading',
          ),
        });
      }
    }
  }, [image, t, updateUser]);

  const uploading = status.kind === 'uploading';
  const currentUri = image?.uri ?? user.imageUrl ?? undefined;

  return (
    <ScreenBackground>
      <ScrollView
        contentContainerStyle={styles.content}
        keyboardShouldPersistTaps="handled"
      >
        <View style={styles.preview}>
          <Avatar uri={currentUri} name={user.name} size={128} />
        </View>
        <Button
          variant="secondary"
          icon="camera-plus-outline"
          title={t('choosePhoto')}
          onPress={pick}
          disabled={uploading}
        />
        {status.kind === 'error' ? (
          <View style={styles.message}>
            <Banner kind="error" message={status.message} />
          </View>
        ) : null}
        {status.kind === 'success' ? (
          <View style={styles.message}>
            <Banner kind="success" message={t('uploadSucess')} />
          </View>
        ) : null}
        <Button
          title={t('save')}
          onPress={upload}
          loading={uploading}
          style={styles.save}
        />
      </ScrollView>
    </ScreenBackground>
  );
}

const styles = StyleSheet.create({
  content: { padding: spacing.lg },
  preview: { alignItems: 'center', marginVertical: spacing.xl },
  message: { marginTop: spacing.lg },
  save: { marginTop: spacing.lg },
});
