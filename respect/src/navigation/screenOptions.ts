import { StyleSheet } from 'react-native';
import type { NativeStackNavigationOptions } from '@react-navigation/native-stack';
import { colors } from '../theme';

const TITLE_SIZE = 18;

/** Header look shared (a function: the colours follow the light or dark scheme) by every stack: white surface, bold centred title, hairline below. */
export const stackScreenOptions = (): NativeStackNavigationOptions => ({
  headerTitleAlign: 'center',
  headerShadowVisible: false,
  headerStyle: { backgroundColor: colors.surface },
  headerTitleStyle: {
    color: colors.text,
    fontSize: TITLE_SIZE,
    fontWeight: '700',
  },
  // The platform back arrow, tinted ink: reliable on every device and what people already know.
  headerTintColor: colors.text,
  // The native header cannot draw a bottom border, so the content area draws it as its top edge.
  contentStyle: {
    backgroundColor: colors.canvas,
    borderTopWidth: StyleSheet.hairlineWidth,
    borderTopColor: colors.divider,
  },
});

/** For screens that hide the header: no hairline, just the canvas. */
export const headerlessContentStyle = () => ({
  backgroundColor: colors.canvas,
});
