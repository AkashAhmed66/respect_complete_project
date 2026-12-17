import React, { useState, type ComponentProps } from 'react';
import { StyleSheet, type TextInput } from 'react-native';
import { useTranslation } from 'react-i18next';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { PressableScale, TextField } from '../ui';
import { colors, spacing, touch } from '../../theme';

type Props = Omit<
  ComponentProps<typeof TextField>,
  'ref' | 'secureTextEntry' | 'trailing'
> & { inputRef?: React.Ref<TextInput> };

/** A password field with a 48 dp show/hide button. */
export function PasswordField({ inputRef, ...fieldProps }: Props) {
  const { t } = useTranslation();
  const [visible, setVisible] = useState(false);

  return (
    <TextField
      {...fieldProps}
      ref={inputRef}
      icon="lock-outline"
      secureTextEntry={!visible}
      autoCapitalize="none"
      autoCorrect={false}
      trailing={
        <PressableScale
          onPress={() => setVisible(v => !v)}
          accessibilityRole="button"
          accessibilityLabel={visible ? t('hidePassword') : t('showPassword')}
          style={styles.toggle}
        >
          <Icon
            name={visible ? 'eye-outline' : 'eye-off-outline'}
            size={24}
            color={colors.textMuted}
          />
        </PressableScale>
      }
    />
  );
}

const styles = StyleSheet.create({
  toggle: {
    width: touch.min,
    height: touch.min,
    marginEnd: -spacing.sm,
    alignItems: 'center',
    justifyContent: 'center',
  },
});
