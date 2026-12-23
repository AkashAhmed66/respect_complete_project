import React, { useCallback, useEffect, useState } from 'react';
import {
  Alert,
  Image,
  Linking,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import ImageViewing from 'react-native-image-viewing';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { useTranslation } from 'react-i18next';
import { AppText } from './AppText';
import { Button } from './Button';
import { PressableScale } from './PressableScale';
import { colors, radius, spacing, lazyStyles } from '../../theme';
import { readableInk } from '../../utils/contrast';
import {
  looksFormatted,
  parseRichText,
  scriptText,
  type Align,
  type CalloutTone,
  type ListItem,
  type RichBlock,
  type Span,
  type TextSize,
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

const SIZE_SCALE: Record<TextSize, number> = {
  small: 0.85,
  large: 1.3,
  huge: 1.7,
};

const TONES = lazyStyles(
  (): Record<
    CalloutTone,
    { bar: string; background: string; icon: string }
  > => ({
    info: {
      bar: colors.primary,
      background: colors.primarySoft,
      icon: 'information-outline',
    },
    tip: {
      bar: colors.success,
      background: colors.successSoft,
      icon: 'lightbulb-on-outline',
    },
    warning: {
      bar: colors.warning,
      background: colors.warningSoft,
      icon: 'alert-outline',
    },
    danger: {
      bar: colors.danger,
      background: colors.dangerSoft,
      icon: 'alert-octagon-outline',
    },
  }),
);

/** Opens a web, mail or phone address; says so when the phone cannot. */
function useOpenLink() {
  const { t } = useTranslation();
  return useCallback(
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
}

/** The links of a line that holds nothing but "button" links; null when it holds anything else. */
function buttonsOf(spans: Span[]): { label: string; href: string }[] | null {
  const buttons: { label: string; href: string }[] = [];
  for (const span of spans) {
    if (span.br || (span.text ?? '').trim() === '') {
      continue;
    }
    if (!span.button || !span.href) {
      return null;
    }
    const last = buttons[buttons.length - 1];
    if (last && last.href === span.href) {
      last.label += span.text ?? '';
    } else {
      buttons.push({ label: span.text ?? '', href: span.href });
    }
  }
  return buttons.length > 0 ? buttons : null;
}

function RichImage({ src, alt }: { src: string; alt: string }) {
  const { t } = useTranslation();
  const [ratio, setRatio] = useState(16 / 9);
  const [failed, setFailed] = useState(false);
  const [open, setOpen] = useState(false);

  useEffect(() => {
    let alive = true;
    Image.getSize(
      src,
      (width, height) => {
        if (alive && width > 0 && height > 0) {
          setRatio(width / height);
        }
      },
      () => alive && setFailed(true),
    );
    return () => {
      alive = false;
    };
  }, [src]);

  if (failed) {
    return null;
  }
  return (
    <View style={styles.figure}>
      <PressableScale
        accessibilityRole="imagebutton"
        accessibilityLabel={alt || t('ticketViewImage')}
        scaleTo={0.98}
        onPress={() => setOpen(true)}
      >
        <Image
          source={{ uri: src }}
          style={[styles.picture, { aspectRatio: ratio }]}
          resizeMode="cover"
          accessibilityIgnoresInvertColors
        />
      </PressableScale>
      {alt ? (
        <AppText
          variant="caption"
          color={colors.textMuted}
          style={styles.caption}
        >
          {alt}
        </AppText>
      ) : null}
      <ImageViewing
        images={[{ uri: src }]}
        imageIndex={0}
        visible={open}
        onRequestClose={() => setOpen(false)}
      />
    </View>
  );
}

function RichVideo({ id }: { id: string }) {
  const { t } = useTranslation();
  const open = useOpenLink();
  return (
    <PressableScale
      accessibilityRole="button"
      accessibilityLabel={t('playVideo')}
      scaleTo={0.98}
      onPress={() => open(`https://www.youtube.com/watch?v=${id}`)}
    >
      <View style={styles.video}>
        <Image
          source={{ uri: `https://img.youtube.com/vi/${id}/hqdefault.jpg` }}
          style={styles.videoPicture}
          resizeMode="cover"
          accessibilityIgnoresInvertColors
        />
        <View style={styles.play}>
          <Icon name="play" size={34} color="#FFFFFF" />
        </View>
      </View>
    </PressableScale>
  );
}

function RichTable({
  rows,
  header,
  size,
  lineHeight,
  color,
}: {
  rows: string[][];
  header: boolean;
  size: number;
  lineHeight: number;
  color: string;
}) {
  const columns = Math.max(...rows.map(row => row.length));
  const wide = columns > 3;
  const table = (
    <View style={styles.table}>
      {rows.map((row, r) => {
        const heading = header && r === 0;
        return (
          <View
            key={r}
            style={[
              styles.row,
              r > 0 && styles.rowLine,
              heading && styles.headingRow,
            ]}
          >
            {Array.from({ length: columns }).map((_, c) => (
              <View
                key={c}
                style={[
                  styles.cell,
                  wide ? styles.cellWide : styles.cellFlex,
                  c > 0 && styles.cellLine,
                ]}
              >
                <AppText
                  color={color}
                  style={[
                    {
                      fontSize: Math.round(size * 0.94),
                      lineHeight: Math.round(lineHeight * 0.9),
                    },
                    heading && styles.bold,
                  ]}
                >
                  {row[c] ?? ''}
                </AppText>
              </View>
            ))}
          </View>
        );
      })}
    </View>
  );
  return wide ? (
    <ScrollView horizontal showsHorizontalScrollIndicator>
      {table}
    </ScrollView>
  ) : (
    table
  );
}

/** What is drawn: neighbouring call-outs of one kind share a box. */
type Unit =
  | { type: 'block'; block: RichBlock }
  | { type: 'callouts'; tone: CalloutTone; lines: Span[][] };

function toUnits(blocks: RichBlock[]): Unit[] {
  const units: Unit[] = [];
  for (const block of blocks) {
    const last = units[units.length - 1];
    if (block.kind === 'callout') {
      if (last && last.type === 'callouts' && last.tone === block.tone) {
        last.lines.push(block.spans);
      } else {
        units.push({
          type: 'callouts',
          tone: block.tone,
          lines: [block.spans],
        });
      }
    } else {
      units.push({ type: 'block', block });
    }
  }
  return units;
}

/**
 * Text written with the dashboard's editor: headings, bold, italic, underline, strike-through, sub/superscript,
 * colours, sizes, lists and checklists, quotes, call-out boxes, alignment, indents, links and button links, dividers,
 * pictures, YouTube cards and tables, drawn with ordinary views (see utils/richText).
 */
export function RichText({
  html,
  fallback,
  selectable = false,
  size = 16,
  lineHeight = 24,
  color = colors.text,
}: Props) {
  const open = useOpenLink();

  const plainText = (text: string) => (
    <AppText
      selectable={selectable}
      color={color}
      style={{ fontSize: size, lineHeight }}
    >
      {text}
    </AppText>
  );

  if (!html || !looksFormatted(html)) {
    const text = fallback ?? html;
    return text ? plainText(text) : null;
  }

  const blocks = parseRichText(html);
  if (blocks.length === 0) {
    return fallback ? plainText(fallback) : null;
  }

  const base = { fontSize: size, lineHeight };

  const spans = (list: Span[]) =>
    list.map((span, index) => {
      if (span.br) {
        return '\n';
      }
      const linked = span.href !== undefined && span.href !== '';
      const scale = span.size ? SIZE_SCALE[span.size] : 1;
      const text = span.script
        ? scriptText(span.text ?? '', span.script)
        : span.text;
      const underline = span.underline || linked;
      return (
        <Text
          key={index}
          style={[
            span.bold && styles.bold,
            span.italic && styles.italic,
            underline && span.strike
              ? styles.underlineStrike
              : span.strike
              ? styles.strike
              : underline
              ? styles.underline
              : null,
            span.size
              ? {
                  fontSize: Math.round(size * scale),
                  lineHeight: Math.round(lineHeight * Math.max(1, scale)),
                }
              : null,
            span.color || span.background
              ? {
                  color: readableInk(
                    span.color,
                    span.background,
                    colors.surface,
                    colors.text,
                  ),
                }
              : null,
            span.background ? { backgroundColor: span.background } : null,
            linked ? styles.link : null,
            linked && span.button ? styles.bold : null,
          ]}
          accessibilityRole={linked ? 'link' : undefined}
          onPress={linked ? () => open(span.href as string) : undefined}
        >
          {text}
        </Text>
      );
    });

  const textAlign = (align?: Align) => (align ? { textAlign: align } : null);
  const indented = (indent?: number) =>
    indent ? { paddingLeft: indent * spacing.xl } : null;

  /** Numbers restart for every list and count the items of the same level. */
  const listView = (items: ListItem[], index: number) => {
    const counters: number[] = [];
    return (
      <View key={index} style={styles.list}>
        {items.map((entry, i) => {
          counters.length = entry.level + 1;
          counters[entry.level] = (counters[entry.level] ?? 0) + 1;
          return (
            <View
              key={i}
              style={[
                styles.item,
                {
                  paddingLeft:
                    entry.level * spacing.lg + (entry.indent ?? 0) * spacing.xl,
                },
              ]}
            >
              {entry.marker === 'check' ? (
                <Icon
                  name={
                    entry.done ? 'checkbox-marked' : 'checkbox-blank-outline'
                  }
                  size={Math.round(size * 1.25)}
                  color={entry.done ? colors.success : colors.textSubtle}
                  style={styles.box}
                  accessibilityLabel={entry.done ? '✓' : '☐'}
                />
              ) : (
                <AppText
                  color={color}
                  style={[base, styles.marker]}
                  accessibilityElementsHidden
                  importantForAccessibility="no"
                >
                  {entry.marker === 'ordered'
                    ? `${counters[entry.level]}.`
                    : '•'}
                </AppText>
              )}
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
  };

  const block = (item: RichBlock, index: number) => {
    switch (item.kind) {
      case 'list':
        return listView(item.items, index);
      case 'divider':
        return <View key={index} style={styles.divider} />;
      case 'video':
        return <RichVideo key={index} id={item.id} />;
      case 'image':
        return <RichImage key={index} src={item.src} alt={item.alt} />;
      case 'table':
        return (
          <RichTable
            key={index}
            rows={item.rows}
            header={item.header}
            size={size}
            lineHeight={lineHeight}
            color={color}
          />
        );
      case 'callout':
        return null; // drawn through callouts()
      default:
        break;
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
            indented(item.indent),
          ]}
        >
          {spans(item.spans)}
        </AppText>
      );
    }

    if (item.kind === 'quote') {
      return (
        <View key={index} style={[styles.quote, indented(item.indent)]}>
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

    // A line made only of button links is drawn as buttons.
    const buttons = buttonsOf(item.spans);
    if (buttons) {
      return (
        <View key={index} style={styles.buttons}>
          {buttons.map((entry, i) => (
            <Button
              key={i}
              title={entry.label.trim()}
              icon="open-in-new"
              onPress={() => open(entry.href)}
            />
          ))}
        </View>
      );
    }

    return (
      <AppText
        key={index}
        selectable={selectable}
        color={color}
        style={[base, textAlign(item.align), indented(item.indent)]}
      >
        {spans(item.spans)}
      </AppText>
    );
  };

  return (
    <View style={styles.root}>
      {toUnits(blocks).map((unit, index) => {
        if (unit.type === 'block') {
          return block(unit.block, index);
        }
        const tone = TONES[unit.tone];
        return (
          <View
            key={index}
            style={[
              styles.callout,
              { borderLeftColor: tone.bar, backgroundColor: tone.background },
            ]}
          >
            <Icon
              name={tone.icon}
              size={Math.round(size * 1.3)}
              color={tone.bar}
              style={styles.calloutIcon}
            />
            <View style={styles.calloutText}>
              {unit.lines.map((line, i) => (
                <AppText
                  key={i}
                  selectable={selectable}
                  color={color}
                  style={base}
                >
                  {spans(line)}
                </AppText>
              ))}
            </View>
          </View>
        );
      })}
    </View>
  );
}

const styles = lazyStyles(() =>
  StyleSheet.create({
    root: { gap: spacing.sm },
    bold: { fontWeight: '700' },
    italic: { fontStyle: 'italic' },
    underline: { textDecorationLine: 'underline' },
    strike: { textDecorationLine: 'line-through' },
    underlineStrike: { textDecorationLine: 'underline line-through' },
    link: { color: colors.primary, textDecorationLine: 'underline' },
    list: { gap: spacing.xs },
    item: { flexDirection: 'row', gap: spacing.sm },
    marker: { minWidth: 20 },
    box: { marginTop: 1 },
    itemText: { flex: 1 },
    quote: {
      borderLeftWidth: 3,
      borderLeftColor: colors.primary,
      paddingLeft: spacing.md,
    },
    callout: {
      flexDirection: 'row',
      gap: spacing.md,
      padding: spacing.md,
      borderLeftWidth: 4,
      borderRadius: radius.md,
    },
    calloutIcon: { marginTop: 1 },
    calloutText: { flex: 1, gap: spacing.xs },
    divider: {
      height: 1,
      marginVertical: spacing.sm,
      backgroundColor: colors.border,
    },
    buttons: { gap: spacing.sm, marginVertical: spacing.xs },
    figure: { gap: spacing.xs },
    picture: { width: '100%', borderRadius: radius.md },
    caption: { fontStyle: 'italic' },
    video: {
      width: '100%',
      aspectRatio: 16 / 9,
      overflow: 'hidden',
      borderRadius: radius.md,
      backgroundColor: '#000000',
    },
    videoPicture: { width: '100%', height: '100%', opacity: 0.85 },
    play: {
      position: 'absolute',
      top: '50%',
      left: '50%',
      width: 60,
      height: 60,
      marginTop: -30,
      marginLeft: -30,
      borderRadius: 30,
      backgroundColor: 'rgba(0,0,0,0.65)',
      alignItems: 'center',
      justifyContent: 'center',
    },
    table: {
      borderWidth: 1,
      borderColor: colors.border,
      borderRadius: radius.md,
      overflow: 'hidden',
    },
    row: { flexDirection: 'row' },
    rowLine: { borderTopWidth: 1, borderTopColor: colors.border },
    headingRow: { backgroundColor: colors.surfaceSunken },
    cell: { padding: spacing.sm },
    cellFlex: { flex: 1 },
    cellWide: { width: 132 },
    cellLine: { borderLeftWidth: 1, borderLeftColor: colors.border },
  }),
);
