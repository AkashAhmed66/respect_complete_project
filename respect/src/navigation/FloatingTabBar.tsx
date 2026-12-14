import React, { useEffect, useState } from 'react';
import { Keyboard, StyleSheet, View } from 'react-native';
import type { BottomTabBarProps } from '@react-navigation/bottom-tabs';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { AppText, Badge, PressableScale } from '../components/ui';
import { colors, radius, shadow, spacing } from '../theme';

/** Per-route icon (the tab navigator itself supplies label and badge through its options). */
const ICONS: Record<string, string> = {
  home: 'home-variant',
  Notice: 'bullhorn',
  Tips: 'lightbulb-on',
  Grievances: 'message-alert',
  More: 'menu',
};

const BAR_HEIGHT = 72;
const ICON_PILL_WIDTH = 60;
const ICON_PILL_HEIGHT = 34;
const ICON_SIZE = 24;
const GAP_BELOW = 10;

/** True while the on-screen keyboard is open (the bar steps aside so forms stay usable). */
function useKeyboardVisible(): boolean {
  const [visible, setVisible] = useState(false);

  useEffect(() => {
    const show = Keyboard.addListener('keyboardDidShow', () =>
      setVisible(true),
    );
    const hide = Keyboard.addListener('keyboardDidHide', () =>
      setVisible(false),
    );
    return () => {
      show.remove();
      hide.remove();
    };
  }, []);

  return visible;
}

/**
 * A floating tab bar: a rounded, lifted bar inset from the screen edges. The active tab gets a
 * filled pill with a white icon; every tab keeps its text label, so nothing depends on icons alone.
 */
export function FloatingTabBar({
  state,
  descriptors,
  navigation,
  insets,
}: BottomTabBarProps) {
  const keyboardVisible = useKeyboardVisible();
  if (keyboardVisible) {
    return null;
  }

  return (
    <View
      style={[
        styles.wrap,
        { paddingBottom: Math.max(insets.bottom, GAP_BELOW) },
      ]}
    >
      <View style={styles.bar} accessibilityRole="tablist">
        {state.routes.map((route, index) => {
          const { options } = descriptors[route.key];
          const focused = state.index === index;
          const label =
            typeof options.tabBarLabel === 'string'
              ? options.tabBarLabel
              : route.name;
          const badgeValue =
            typeof options.tabBarBadge === 'number' ? options.tabBarBadge : 0;

          const onPress = () => {
            const event = navigation.emit({
              type: 'tabPress',
              target: route.key,
              canPreventDefault: true,
            });
            if (!focused && !event.defaultPrevented) {
              navigation.navigate(route.name, route.params);
            }
          };

          return (
            <PressableScale
              key={route.key}
              haptic
              scaleTo={0.94}
              onPress={onPress}
              onLongPress={() =>
                navigation.emit({ type: 'tabLongPress', target: route.key })
              }
              accessibilityRole="tab"
              accessibilityState={{ selected: focused }}
              accessibilityLabel={
                badgeValue > 0 ? `${label}, ${badgeValue}` : label
              }
              style={styles.item}
            >
              <View style={styles.itemContent}>
                <View style={styles.iconPill}>
                  {/* Mounted only while active, so its rounding is applied from the first draw. */}
                  {focused ? <View style={styles.activeFill} /> : null}
                  <Icon
                    name={ICONS[route.name] ?? 'circle'}
                    size={ICON_SIZE}
                    color={focused ? colors.onPrimary : colors.textMuted}
                  />
                  {badgeValue > 0 ? (
                    <View style={styles.badge}>
                      <Badge count={badgeValue} />
                    </View>
                  ) : null}
                </View>
                <AppText
                  variant="caption"
                  numberOfLines={1}
                  allowFontScaling={false}
                  color={focused ? colors.primary : colors.textMuted}
                  style={focused ? styles.labelActive : styles.label}
                >
                  {label}
                </AppText>
              </View>
            </PressableScale>
          );
        })}
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  // The strip around the bar matches the screens, so the bar reads as floating on the page.
  wrap: {
    backgroundColor: colors.canvas,
    paddingHorizontal: spacing.lg,
    paddingTop: spacing.xs,
  },
  bar: {
    height: BAR_HEIGHT,
    flexDirection: 'row',
    alignItems: 'center',
    paddingHorizontal: spacing.sm,
    backgroundColor: colors.surface,
    borderRadius: radius.xl + 8,
    borderWidth: StyleSheet.hairlineWidth,
    borderColor: colors.divider,
    ...shadow.raised,
  },
  item: { flex: 1 },
  itemContent: {
    alignItems: 'center',
    justifyContent: 'center',
    paddingVertical: spacing.xs,
  },
  iconPill: {
    width: ICON_PILL_WIDTH,
    height: ICON_PILL_HEIGHT,
    borderRadius: radius.pill,
    alignItems: 'center',
    justifyContent: 'center',
  },
  activeFill: {
    ...StyleSheet.absoluteFillObject,
    borderRadius: ICON_PILL_HEIGHT / 2,
    backgroundColor: colors.primary,
  },
  badge: { position: 'absolute', top: -6, end: 2 },
  label: { marginTop: 2, fontWeight: '600' },
  labelActive: { marginTop: 2, fontWeight: '700' },
});
