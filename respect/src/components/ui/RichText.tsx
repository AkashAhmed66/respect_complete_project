import React, { useCallback } from 'react';
import { Alert, Linking, StyleSheet, Text, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import { AppText } from './AppText';
import { colors, spacing } from '../../theme';
import {
  looksFormatted,
  parseRichText,
  type Align,
  type RichBlock,
  type Span,
} from '../../utils/richText';

interface Props {
  /** Formatted text from the API (`description_html`, `details_html`). */
  html?: string | null;
  /** Shown instead, as plain text, when there is no formatted version (older items, older dashboards). */
  fallback?: string | null;
  selectable?: boolean;
  /** Body text size; headings and spacing follow it. */
  size?: number;
  lineHeight?: number;
  color?: string;
}

/**
 * Text written with the dashboard's editor: headings, bold, italic, underline, strike-through, colours, lists, quotes,
 * alignment and links, drawn with ordinary text views (see utils/richText).
 */
export function RichText({
  html,
  fallback,
  selectable = false,
  size = 16,
  lineHeight = 24,
  color = colors.text,
}: Props) {
  const { t } = useTranslation();

  const open = useCallback(
    async (href: string) => {
      try {
        if (!(await Linking.canOpenURL(href))) {
          throw new Error('unsupported url');
        }
        await Linking.openURL(href);
      } catch {
        Alert.alert(t('linkOpenFailed'));
      }
    },
    [t],
  );

  if (!html || !looksFormatted(html)) {
    const text = fallback ?? html;
    return text ? (
      <AppText
        selectable={selectable}
        color={color}
        style={{ fontSize: size, lineHeight }}
      >
        {text}
      </AppText>
    ) : null;
  }

  const blocks = parseRichText(html);
  if (blocks.length === 0) {
    return fallback ? (
      <AppText
        selectable={selectable}
        color={color}
        style={{ fontSize: size, lineHeight }}
      >
        {fallback}
      </AppText>
    ) : null;
  }

  const base = { fontSize: size, lineHeight };

  const spans = (list: Span[], extra: object = {}) =>
    list.map((span, index) => {
      if (span.br) {
        return '\n';
      }
      const linked = span.href !== undefined && span.href !== '';
      return (
        <Text
          key={index}
          style={[
            extra,
            span.bold && styles.bold,
            span.italic && styles.italic,
            decoration(span, linked),
            span.color ? { color: span.color } : null,
            span.background ? { backgroundColor: span.background } : null,
            linked ? { color: colors.primary } : null,
          ]}
          accessibilityRole={linked ? 'link' : undefined}
          onPress={linked ? () => open(span.href as string) : undefined}
        >
          {span.text}
        </Text>
      );
    });

  const decoration = (span: Span, linked: boolean) => {
    const underline = span.underline || linked;
    if (underline && span.strike) return styles.underlineStrike;
    if (span.strike) return styles.strike;
    return underline ? styles.underline : null;
  };

  const textAlign = (align?: Align) => (align ? { textAlign: align } : null);

  const block = (item: RichBlock, index: number) => {
    if (item.kind === 'list') {
      return (
        <View key={index} style={styles.list}>
          {item.items.map((entry, i) => {
            // Numbers restart for every list and count the items on the same level.
            const number = item.ordered
              ? item.items
                  .slice(0, i + 1)
                  .filter(other => other.level === entry.level).length
              : 0;
            return (
              <View
                key={i}
                style={[styles.item, { paddingLeft: entry.level * spacing.lg }]}
              >
                <AppText
                  color={color}
                  style={[base, styles.marker]}
                  accessibilityElementsHidden
                  importantForAccessibility="no"
                >
                  {item.ordered ? `${number}.` : '•'}
                </AppText>
                <AppText
                  selectable={selectable}
                  color={color}
                  style={[base, styles.itemText, textAlign(entry.align)]}
                >
                  {spans(entry.spans)}
                </AppText>
              </View>
            );
          })}
        </View>
      );
    }

    const onlyBreak = item.spans.length === 1 && item.spans[0].br;
    if (onlyBreak) {
      return <View key={index} style={{ height: lineHeight / 2 }} />;
    }

    if (item.kind === 'heading' || item.kind === 'subheading') {
      const scale = item.kind === 'heading' ? 1.3 : 1.12;
      return (
        <AppText
          key={index}
          selectable={selectable}
          accessibilityRole="header"
          color={color}
          style={[
            styles.bold,
            {
              fontSize: Math.round(size * scale),
              lineHeight: Math.round(lineHeight * scale),
            },
            textAlign(item.align),
          ]}
        >
          {spans(item.spans)}
        </AppText>
      );
    }

    if (item.kind === 'quote') {
      return (
        <View key={index} style={styles.quote}>
          <AppText
            selectable={selectable}
            color={colors.textMuted}
            style={[base, textAlign(item.align)]}
          >
            {spans(item.spans)}
          </AppText>
        </View>
      );
    }

    return (
      <AppText
        key={index}
        selectable={selectable}
        color={color}
        style={[base, textAlign(item.align)]}
      >
        {spans(item.spans)}
      </AppText>
    );
  };

  return <View style={styles.root}>{blocks.map(block)}</View>;
}

const styles = StyleSheet.create({
  root: { gap: spacing.sm },
  bold: { fontWeight: '700' },
  italic: { fontStyle: 'italic' },
  underline: { textDecorationLine: 'underline' },
  strike: { textDecorationLine: 'line-through' },
  underlineStrike: { textDecorationLine: 'underline line-through' },
  list: { gap: spacing.xs },
  item: { flexDirection: 'row', gap: spacing.sm },
  marker: { minWidth: 20 },
  itemText: { flex: 1 },
  quote: {
    borderLeftWidth: 3,
    borderLeftColor: colors.primary,
    paddingLeft: spacing.md,
  },
});
