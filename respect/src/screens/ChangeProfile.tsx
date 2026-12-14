import React, { useCallback, useEffect, useRef, useState } from 'react';
import {
  ActivityIndicator,
  Image,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
} from 'react-native';
import DocumentPicker, { isCancel, types } from 'react-native-document-picker';
import ImageResizer from 'react-native-image-resizer';
import MIcon from 'react-native-vector-icons/MaterialCommunityIcons';
import { useTranslation } from 'react-i18next';
import { ScreenBackground } from '../components/ui';
import { meApi, toApiError } from '../api';
import { useCurrentUser, useAuth } from '../context/AuthContext';
import { colors, fontSize, radius, spacing } from '../theme';

const TARGET_BYTES = 100 * 1024;
const MAX_ATTEMPTS = 4;
const START_QUALITY = 80;
const QUALITY_STEP = 15;
const MAX_DIMENSION = 600;

interface PickedImage {
  uri: string;
  name: string;
}

type Status =
  | { kind: 'idle' }
  | { kind: 'uploading' }
  | { kind: 'success' }
  | { kind: 'error'; message: string };

/** Re-encode at decreasing quality until the file is small enough (bounded). */
async function compress(uri: string) {
  let quality = START_QUALITY;
  let result = await ImageResizer.createResizedImage(
    uri,
    MAX_DIMENSION,
    MAX_DIMENSION,
    'JPEG',
    quality,
    0,
  );
  for (
    let attempt = 1;
    attempt < MAX_ATTEMPTS && result.size > TARGET_BYTES;
    attempt++
  ) {
    quality -= QUALITY_STEP;
    result = await ImageResizer.createResizedImage(
      uri,
      MAX_DIMENSION,
      MAX_DIMENSION,
      'JPEG',
      quality,
      0,
    );
  }
  return result;
}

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
      const resized = await compress(image.uri);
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
        <Text style={styles.hint}>{t('selectImage')}</Text>
        {currentUri ? (
          <Image style={styles.preview} source={{ uri: currentUri }} />
        ) : null}
        <Pressable
          style={styles.pick}
          onPress={pick}
          disabled={uploading}
          accessibilityRole="button"
          accessibilityLabel={t('selectImage')}
        >
          <Text style={styles.pickText}>{t('upload')}</Text>
          <MIcon name="camera-plus-outline" size={50} color={colors.text} />
        </Pressable>
        {status.kind === 'error' ? (
          <Text style={styles.error} accessibilityLiveRegion="polite">
            {status.message}
          </Text>
        ) : null}
        {status.kind === 'success' ? (
          <Text style={styles.success} accessibilityLiveRegion="polite">
            {t('uploadSucess')}
          </Text>
        ) : null}
        <Pressable
          style={[
            styles.button,
            (uploading || !image) && styles.buttonDisabled,
          ]}
          onPress={upload}
          disabled={uploading}
          accessibilityRole="button"
          accessibilityState={{ disabled: uploading, busy: uploading }}
          accessibilityLabel={t('upload')}
        >
          {uploading ? (
            <ActivityIndicator color={colors.background} />
          ) : (
            <Text style={styles.buttonText}>{t('upload')}</Text>
          )}
        </Pressable>
      </ScrollView>
    </ScreenBackground>
  );
}

const styles = StyleSheet.create({
  content: { padding: spacing.lg, alignItems: 'center' },
  hint: { alignSelf: 'stretch', color: colors.text, fontSize: fontSize.small },
  preview: {
    height: 160,
    width: 160,
    borderRadius: 80,
    marginVertical: spacing.lg,
  },
  pick: {
    alignSelf: 'stretch',
    minHeight: 88,
    marginTop: spacing.sm,
    backgroundColor: colors.background,
    borderRadius: 15,
    alignItems: 'center',
    justifyContent: 'center',
    elevation: 3,
    shadowColor: colors.text,
    shadowOpacity: 0.1,
    shadowRadius: 3.5,
  },
  pickText: { color: colors.text, fontSize: fontSize.heading },
  error: { alignSelf: 'stretch', color: colors.danger, marginTop: spacing.md },
  success: {
    alignSelf: 'stretch',
    color: colors.success,
    marginTop: spacing.md,
  },
  button: {
    alignSelf: 'stretch',
    minHeight: 48,
    marginTop: spacing.lg,
    backgroundColor: colors.primary,
    borderRadius: radius.md,
    alignItems: 'center',
    justifyContent: 'center',
  },
  buttonDisabled: { opacity: 0.6 },
  buttonText: {
    color: colors.background,
    fontSize: fontSize.body,
    fontWeight: 'bold',
  },
});
