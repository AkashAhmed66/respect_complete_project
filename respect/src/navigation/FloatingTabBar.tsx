import React, { useEffect, useRef, useState } from 'react';
import { Animated, Keyboard, StyleSheet, View } from 'react-native';
import type { BottomTabBarProps } from '@react-navigation/bottom-tabs';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { AppText, Badge, PressableScale } from '../components/ui';
import { colors, shadow, spacing, lazyStyles } from '../theme';

/** Per-route icon (the tab navigator itself supplies label and badge through its options). */
const ICONS: Record<string, string> = {
  home: 'home-outline',
  Notice: 'bullhorn-outline',
  Tips: 'lightbulb-on-outline',
  Grievances: 'message-alert-outline',
  More: 'menu',
};

const BAR_HEIGHT = 66;
const BAR_RADIUS = 22;
const ICON_SIZE = 24;
const GAP_BELOW = 8;

// The notch above the active tab: a circle cut out of the top edge, with rounded shoulders and a dot.
const NOTCH_RADIUS = 22;
const NOTCH_DIP = 16; // how far the notch cuts into the bar
const SHOULDER = 8;
const DOT = 8;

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
 * A floating tab bar: a white capsule inset from the screen edges on a transparent strip. A notch with a
 * dot slides to the active tab, whose outline icon and label turn primary. Every tab keeps its text label,
 * so nothing depends on icons alone.
 */
export function FloatingTabBar({
  state,
  descriptors,
  navigation,
  insets,
}: BottomTabBarProps) {
  const keyboardVisible = useKeyboardVisible();
  const [barWidth, setBarWidth] = useState(0);
  const notchX = useRef(new Animated.Value(0)).current;
  const placed = useRef(false);
  const tabWidth = barWidth / state.routes.length;

  useEffect(() => {
    if (tabWidth === 0) {
      return;
    }
    const toValue = state.index * tabWidth;
    if (!placed.current) {
      placed.current = true;
      notchX.setValue(toValue);
      return;
    }
    Animated.spring(notchX, {
      toValue,
      speed: 18,
      bounciness: 6,
      useNativeDriver: true,
    }).start();
  }, [state.index, tabWidth, notchX]);

  if (keyboardVisible) {
    return null;
  }

  const centre = tabWidth / 2;

  return (
    <View
      style={[
        styles.wrap,
        { paddingBottom: Math.max(insets.bottom, GAP_BELOW) },
      ]}
    >
      <View
        style={styles.bar}
        accessibilityRole="tablist"
        onLayout={event => setBarWidth(event.nativeEvent.layout.width)}
      >
        {/* Clipped to the bar so the notch never draws outside its rounded shape. */}
        <View style={styles.clip} pointerEvents="none">
          {tabWidth > 0 ? (
            <Animated.View
              style={[
                styles.notchLayer,
                { width: tabWidth, transform: [{ translateX: notchX }] },
              ]}
            >
              <View
                style={[
                  styles.notchCircle,
                  {
                    left: centre - NOTCH_RADIUS,
                    top: NOTCH_DIP - NOTCH_RADIUS * 2,
                  },
                ]}
              />
              <View
                style={[
                  styles.shoulder,
                  { left: centre - NOTCH_RADIUS - SHOULDER + 2 },
                ]}
              >
                <View style={[styles.shoulderCurve, styles.curveLeft]} />
              </View>
              <View
                style={[styles.shoulder, { left: centre + NOTCH_RADIUS - 2 }]}
              >
                <View style={styles.shoulderCurve} />
              </View>
              <View style={[styles.dot, { left: centre - DOT / 2 }]} />
            </Animated.View>
          ) : null}
        </View>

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
                <View style={styles.iconBox}>
                  <Icon
                    name={ICONS[route.name] ?? 'circle-outline'}
                    size={ICON_SIZE}
                    color={focused ? colors.primary : colors.textMuted}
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

const styles = lazyStyles(() =>
  StyleSheet.create({
    // Transparent: only the capsule itself is drawn, so it reads as floating over the page.
    wrap: {
      backgroundColor: 'transparent',
      paddingHorizontal: spacing.lg,
      paddingTop: spacing.xs,
    },
    bar: {
      height: BAR_HEIGHT,
      flexDirection: 'row',
      alignItems: 'flex-end',
      backgroundColor: colors.surface,
      borderRadius: BAR_RADIUS,
      borderWidth: StyleSheet.hairlineWidth,
      borderColor: colors.divider,
      ...shadow.raised,
      shadowOpacity: 0.07,
      shadowRadius: 12,
      elevation: 3,
    },
    clip: {
      ...StyleSheet.absoluteFillObject,
      borderRadius: BAR_RADIUS,
      overflow: 'hidden',
    },
    notchLayer: {
      position: 'absolute',
      top: 0,
      left: 0,
      height: NOTCH_DIP + SHOULDER,
    },
    // Same colour as the strip behind the bar, so the circle reads as a bite out of the white.
    notchCircle: {
      position: 'absolute',
      width: NOTCH_RADIUS * 2,
      height: NOTCH_RADIUS * 2,
      borderRadius: NOTCH_RADIUS,
      backgroundColor: colors.canvas,
    },
    // Rounds the sharp corner where the notch meets the flat top edge.
    shoulder: {
      position: 'absolute',
      top: 0,
      width: SHOULDER,
      height: SHOULDER,
      overflow: 'hidden',
      backgroundColor: colors.canvas,
    },
    shoulderCurve: {
      position: 'absolute',
      top: 0,
      left: 0,
      width: SHOULDER * 2,
      height: SHOULDER * 2,
      borderRadius: SHOULDER,
      backgroundColor: colors.surface,
    },
    curveLeft: { left: -SHOULDER },
    dot: {
      position: 'absolute',
      top: 4,
      width: DOT,
      height: DOT,
      borderRadius: DOT / 2,
      backgroundColor: colors.primary,
    },
    item: { flex: 1 },
    itemContent: {
      alignItems: 'center',
      justifyContent: 'flex-end',
      height: BAR_HEIGHT,
      paddingTop: NOTCH_DIP + 2,
      paddingBottom: 8,
    },
    iconBox: {
      flex: 1,
      width: 40,
      alignItems: 'center',
      justifyContent: 'center',
    },
    badge: { position: 'absolute', top: 0, end: 2 },
    label: { marginTop: 2, fontWeight: '600' },
    labelActive: { marginTop: 2, fontWeight: '700' },
  }),
);
