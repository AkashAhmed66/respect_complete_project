import React from 'react';
import { I18nManager, StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { AppText, Banner, PressableScale, TextField } from '../ui';
import AnonymityCard from './AnonymityCard';
import PhotoField from './PhotoField';
import { DETAILS_MAX, TITLE_MAX, type DetailsErrors } from './ticketLogic';
import type { PickedImage } from './useTicketImage';
import { colors, radius, spacing, touch, lazyStyles } from '../../theme';

interface Props {
  topic: string;
  title: string;
  details: string;
  anonymous: boolean;
  image: PickedImage | null;
  errors: DetailsErrors;
  submitting: boolean;
  banner: string | null;
  onTitle: (value: string) => void;
  onDetails: (value: string) => void;
  onAnonymous: (value: boolean) => void;
  onChangeTopic: () => void;
  onPick: () => void;
  onClearImage: () => void;
}

/** Step 2: everything else about the report, in one calm column. */
export default function DetailsStep(props: Props) {
  const { t } = useTranslation();
  const { errors, submitting } = props;
  return (
    <View style={styles.column}>
      <PressableScale
        accessibilityRole="button"
        accessibilityLabel={`${t(props.topic)}. ${t('ticketChangeCategory')}`}
        onPress={props.onChangeTopic}
        disabled={submitting}
        style={styles.topic}
      >
        <AppText
          variant="bodyStrong"
          numberOfLines={1}
          style={styles.topicText}
        >
          {t(props.topic)}
        </AppText>
        <AppText variant="label" color={colors.accent}>
          {t('ticketChangeCategory')}
        </AppText>
        <Icon
          name={I18nManager.isRTL ? 'chevron-left' : 'chevron-right'}
          size={22}
          color={colors.accent}
        />
      </PressableScale>
      <TextField
        label={t('ticketTitleLabel')}
        value={props.title}
        onChangeText={props.onTitle}
        editable={!submitting}
        maxLength={TITLE_MAX}
        returnKeyType="next"
        error={errors.title ? t('ticketTitleRequired') : null}
      />
      <TextField
        label={t('ticketDetailsLabel')}
        value={props.details}
        onChangeText={props.onDetails}
        editable={!submitting}
        multiline
        maxLength={DETAILS_MAX}
        helper={t('ticketDetailsHint', {
          count: props.details.length,
          max: DETAILS_MAX,
        })}
        error={errors.details ? t('ticketDetailsRequired') : null}
      />
      <PhotoField
        image={props.image}
        disabled={submitting}
        onPick={props.onPick}
        onClear={props.onClearImage}
      />
      <AnonymityCard
        value={props.anonymous}
        disabled={submitting}
        onChange={props.onAnonymous}
      />
      {props.banner ? <Banner kind="error" message={props.banner} /> : null}
    </View>
  );
}

const styles = lazyStyles(() =>
  StyleSheet.create({
    column: { gap: spacing.lg },
    topic: {
      flexDirection: 'row',
      alignItems: 'center',
      gap: spacing.sm,
      minHeight: touch.min,
      paddingHorizontal: spacing.lg,
      backgroundColor: colors.accentSoft,
      borderRadius: radius.pill,
    },
    topicText: { flex: 1 },
  }),
);
