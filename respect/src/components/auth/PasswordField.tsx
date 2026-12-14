import React, { useState } from 'react';
import {
  Pressable,
  StyleSheet,
  TextInput,
  View,
  type StyleProp,
  type TextInputProps,
  type ViewStyle,
} from 'react-native';
import { useTranslation } from 'react-i18next';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { colors, radius, spacing } from '../../theme';

interface Props
  extends Pick<
    TextInputProps,
    | 'value'
    | 'onChangeText'
    | 'placeholder'
    | 'textContentType'
    | 'autoComplete'
    | 'returnKeyType'
    | 'onSubmitEditing'
    | 'editable'
    | 'blurOnSubmit'
  > {
  inputRef?: React.Ref<TextInput>;
  leftIcon?: React.ReactNode;
  style?: StyleProp<ViewStyle>;
}

/** A password input with a show/hide toggle. */
export function PasswordField({
  inputRef,
  leftIcon,
  style,
  ...inputProps
}: Props) {
  const { t } = useTranslation();
  const [visible, setVisible] = useState(false);

  return (
    <View style={[styles.container, style]}>
      {leftIcon}
      <TextInput
        {...inputProps}
        ref={inputRef}
        accessibilityLabel={inputProps.placeholder}
        placeholderTextColor={colors.textSubtle}
        style={styles.input}
        secureTextEntry={!visible}
        autoCapitalize="none"
        autoCorrect={false}
      />
      <Pressable
        onPress={() => setVisible(v => !v)}
        style={styles.toggle}
        accessibilityRole="button"
        accessibilityLabel={visible ? t('hidePassword') : t('showPassword')}
      >
        <Icon
          name={visible ? 'eye' : 'eye-off'}
          size={22}
          color={colors.textSubtle}
        />
      </Pressable>
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: colors.background,
    borderRadius: radius.md,
    elevation: 3,
    shadowColor: colors.text,
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.25,
    shadowRadius: 3.84,
    paddingStart: spacing.sm,
  },
  input: { flex: 1, minHeight: 48, color: colors.text },
  toggle: {
    minWidth: 44,
    minHeight: 44,
    alignItems: 'center',
    justifyContent: 'center',
  },
});
