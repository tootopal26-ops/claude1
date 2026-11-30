import type { BottomTabBarProps } from 'expo-router/tabs';
import { useEffect, useRef, useState } from 'react';
import { Animated, View, type LayoutChangeEvent } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import Svg, { Defs, LinearGradient, RadialGradient, Rect, Stop } from 'react-native-svg';

import { useSoundOptional } from '../../sound/SoundContext';
import { AnimatedText } from '../../theme/Text';
import { DURATION, EASE, SPRING, useReducedMotion } from '../../theme/motion';
import { makeStyles, useTheme } from '../../theme/ThemeContext';
import { MAX_CONTENT_WIDTH, RADIUS, SIZE, SPACE } from '../../theme/tokens';
import { PressableScale } from '../interaction/PressableScale';
import { NavIcon, type NavIconName } from './NavIcons';

/**
 * The three primary destinations, in order. Nothing else is a primary tab.
 */
const ITEMS: Record<string, { label: string; icon: NavIconName }> = {
  leaderboard: { label: 'Leaderboard', icon: 'leaderboard' },
  index: { label: 'Home', icon: 'home' },
  profile: { label: 'Profile', icon: 'profile' },
};

// The icon/label block's own layout — kept as named constants (not literals re-typed in the
// styles below) so the geometry math below and the actual rendered sizes can never drift apart.
const ICON_SIZE = 24;
const ITEM_GAP = 3;
const LABEL_LINE_HEIGHT = 14;
const CONTENT_BLOCK_HEIGHT = ICON_SIZE + ITEM_GAP + LABEL_LINE_HEIGHT;

/**
 * Extra breathing room at the bottom of the bar, reserved for the underline and its glow —
 * added to the row's own height (not just padding), so the icon/label block — which `.item`
 * centers in whatever height the row has — sits higher, with real space below it. Because
 * centering splits the added height between top and bottom, the content only moves up by half
 * of this; the formulas below account for that rather than assuming the full amount.
 */
const INDICATOR_ZONE = 16;
const BAR_ROW_HEIGHT = SIZE.navBar + INDICATOR_ZONE;
/** Where the icon itself actually lands once centered in the (taller) row — the one number
 *  everything else here (the underline and its glow) is positioned relative to. */
const ICON_TOP = (BAR_ROW_HEIGHT - CONTENT_BLOCK_HEIGHT) / 2;

/** The glowing underline beneath the active tab's icon and label — a share of the item's own
 *  width, thin and fully rounded, replacing the old background pill. */
const UNDERLINE_WIDTH_SHARE = 0.46;
const UNDERLINE_HEIGHT = 3;
/** Clear space between the label's own bottom edge and the underline, so it never crowds the text. */
const UNDERLINE_GAP = 6;
const UNDERLINE_TOP = ICON_TOP + CONTENT_BLOCK_HEIGHT + UNDERLINE_GAP;

/**
 * The soft glow behind the underline. Its own box is deliberately bigger than the glow it
 * draws — the same trick AmbientGlow uses — so the radial gradient's `rx`/`ry` (never a
 * single `r`, which distorts into a hard-edged ellipse on a box this shape) can fade all the
 * way to fully transparent well inside the box, with margin to spare. That margin is what
 * keeps it looking like a soft light instead of a visible rounded-rectangle tile. Sized to
 * stay clear of the label's own glyphs rather than washing over them.
 */
const GLOW_WIDTH_SHARE = 1.3;
const GLOW_HEIGHT = 16;
const GLOW_TOP = UNDERLINE_TOP - (GLOW_HEIGHT - UNDERLINE_HEIGHT) / 2;
/** Smooth, spring-based, never bouncy. */
const ICON_MORPH_MS = 300;
const POP_OUT_MS = 130;
const POP_PEAK_SCALE = 1.12;

/** Space a scrolling screen must leave at its bottom so nothing hides behind the bar. */
export function useBottomNavSpace(): number {
  const insets = useSafeAreaInsets();
  return BAR_ROW_HEIGHT + insets.bottom + SPACE.sm;
}

/**
 * The bottom navigation bar: Leaderboard · Home · Profile — a flat, full-width bar on the
 * app's dark canvas (that canvas colour is fixed, unlike the underline below). Unselected
 * icons are hollow grey outlines with muted labels; the selected icon morphs into a solid
 * white silhouette with a white label and a thin glowing underline beneath it, tinted with
 * the active accent colour. The underline slides to the newly selected item on one spring —
 * it never disappears and reappears. Re-tapping the current tab never pushes a duplicate
 * screen (the screen scrolls to top).
 */
export function BottomNav({ state, descriptors, emitter, navigateToTab }: BottomTabBarProps) {
  const styles = useStyles();
  const insets = useSafeAreaInsets();
  const reduced = useReducedMotion();
  const sound = useSoundOptional();
  const entrance = useRef(new Animated.Value(0)).current;
  const routes = state.routes.filter((route) => ITEMS[route.name]);
  const selected = Math.max(0, routes.findIndex((route) => route.key === state.routes[state.index]?.key));

  useEffect(() => {
    Animated.timing(entrance, { toValue: 1, duration: DURATION.screen, easing: EASE.out, useNativeDriver: true }).start();
  }, [entrance]);

  return (
    <Animated.View
      style={[
        styles.wrap,
        { opacity: entrance, transform: [{ translateY: entrance.interpolate({ inputRange: [0, 1], outputRange: [reduced ? 0 : 10, 0] }) }] },
      ]}
    >
      <View style={[styles.bar, { paddingBottom: insets.bottom }]} accessibilityRole="tablist">
        <View style={styles.row}>
          <SelectionIndicator index={selected} count={routes.length} reduced={reduced} />
          {routes.map((route, index) => {
            const item = ITEMS[route.name];
            const focused = index === selected;

            const onPress = () => {
              const event = emitter.emit({ type: 'tabPress', target: route.key, canPreventDefault: true });
              if (!focused && !event.defaultPrevented) {
                sound.playSelection();
                navigateToTab(route.key);
              }
            };

            return (
              <NavItem
                key={route.key}
                label={item.label}
                icon={item.icon}
                focused={focused}
                reduced={reduced}
                onPress={onPress}
                onLongPress={() => emitter.emit({ type: 'tabLongPress', target: route.key })}
                accessibilityLabel={descriptors[route.key]?.options.tabBarAccessibilityLabel ?? item.label}
              />
            );
          })}
        </View>
      </View>
    </Animated.View>
  );
}

/**
 * The travelling selection mark beneath the selected item: a soft glow and, in front of it,
 * the underline itself — a thin rounded bar with a subtle brand-coloured sheen along its
 * length. Both share one spring-animated horizontal position (native driver), so they slide
 * together to the newly selected tab rather than disappearing and reappearing. Both re-read
 * `colors.brand` on every render, so changing the accent colour in Settings updates them
 * immediately, with no restart.
 */
function SelectionIndicator({ index, count, reduced }: { index: number; count: number; reduced: boolean }) {
  const styles = useStyles();
  const { colors } = useTheme();
  const brand = colors.brand;
  const brandHover = colors.brandHover;
  const [barWidth, setBarWidth] = useState(0);
  const position = useRef(new Animated.Value(index)).current;
  const first = useRef(true);

  useEffect(() => {
    if (first.current) {
      first.current = false;
      position.setValue(index);
      return;
    }

    if (reduced) {
      position.setValue(index);
      return;
    }

    Animated.spring(position, { ...SPRING, toValue: index }).start();
  }, [index, reduced, position]);

  const onLayout = (event: LayoutChangeEvent) => setBarWidth(event.nativeEvent.layout.width);
  const itemWidth = barWidth > 0 ? barWidth / Math.max(count, 1) : 0;
  const underlineWidth = itemWidth * UNDERLINE_WIDTH_SHARE;
  const glowWidth = itemWidth * GLOW_WIDTH_SHARE;

  // Each shape has its own width, so each gets its own centred travel path over the same item slots.
  const centerX = (width: number) =>
    position.interpolate({
      inputRange: [0, Math.max(count - 1, 1)],
      outputRange: [(itemWidth - width) / 2, itemWidth * Math.max(count - 1, 1) + (itemWidth - width) / 2],
    });

  if (itemWidth <= 0) {
    return <View style={styles.indicatorLayer} onLayout={onLayout} pointerEvents="none" accessibilityElementsHidden importantForAccessibility="no-hide-descendants" />;
  }

  return (
    <View style={styles.indicatorLayer} onLayout={onLayout} pointerEvents="none" accessibilityElementsHidden importantForAccessibility="no-hide-descendants">
      <Animated.View style={[styles.glow, { width: glowWidth, transform: [{ translateX: centerX(glowWidth) }] }]}>
        <Svg width="100%" height="100%">
          <Defs>
            {/* Anchored at the centre, with separate x/y radii well short of the box's own
                edges (never a single `r`, which distorts into a hard-edged ellipse here) —
                the same recipe as AmbientGlow. The box is generously bigger than the visible
                glow, so the fade to fully transparent happens with room to spare and never
                reads as a rectangle. */}
            <RadialGradient id="mm-nav-glow" cx="50%" cy="50%" rx="40%" ry="85%">
              <Stop offset="0" stopColor={brand} stopOpacity={0.4} />
              <Stop offset="0.6" stopColor={brand} stopOpacity={0.14} />
              <Stop offset="1" stopColor={brand} stopOpacity={0} />
            </RadialGradient>
          </Defs>
          <Rect x="0" y="0" width="100%" height="100%" fill="url(#mm-nav-glow)" />
        </Svg>
      </Animated.View>
      <Animated.View style={[styles.underline, { width: underlineWidth, transform: [{ translateX: centerX(underlineWidth) }] }]}>
        <Svg width="100%" height="100%">
          <Defs>
            {/* A faint shimmer along the bar's own length, brightest in the middle — not a
                flat fill, but still a crisp, fully opaque line (the glow above is what's
                soft; this stays sleek and minimal). */}
            <LinearGradient id="mm-nav-underline" x1="0" y1="0" x2="1" y2="0">
              <Stop offset="0" stopColor={brand} />
              <Stop offset="0.5" stopColor={brandHover} />
              <Stop offset="1" stopColor={brand} />
            </LinearGradient>
          </Defs>
          <Rect x="0" y="0" width="100%" height="100%" rx={UNDERLINE_HEIGHT / 2} ry={UNDERLINE_HEIGHT / 2} fill="url(#mm-nav-underline)" />
        </Svg>
      </Animated.View>
    </View>
  );
}

function NavItem({
  label,
  icon,
  focused,
  reduced,
  onPress,
  onLongPress,
  accessibilityLabel,
}: {
  label: string;
  icon: NavIconName;
  focused: boolean;
  reduced: boolean;
  onPress: () => void;
  onLongPress: () => void;
  accessibilityLabel: string;
}) {
  const styles = useStyles();
  const active = useRef(new Animated.Value(focused ? 1 : 0)).current;
  const pop = useRef(new Animated.Value(1)).current;
  const wasFocused = useRef(focused);

  useEffect(() => {
    Animated.timing(active, { toValue: focused ? 1 : 0, duration: ICON_MORPH_MS, easing: EASE.inOut, useNativeDriver: true }).start();
    // Scale from 1.0 to 1.12 and settle back to 1.0 — only when this tab just became selected.
    if (focused && !wasFocused.current && !reduced) {
      pop.setValue(1);
      Animated.sequence([
        Animated.timing(pop, { toValue: POP_PEAK_SCALE, duration: POP_OUT_MS, easing: EASE.out, useNativeDriver: true }),
        Animated.spring(pop, { ...SPRING, toValue: 1 }),
      ]).start();
    }
    wasFocused.current = focused;
  }, [focused, reduced, active, pop]);

  return (
    <PressableScale
      onPress={onPress}
      onLongPress={onLongPress}
      accessibilityRole="tab"
      aria-selected={focused}
      accessibilityLabel={accessibilityLabel}
      sound={null}
      haptic={null}
      layoutStyle={styles.itemLayout}
      style={styles.item}
    >
      <Animated.View style={[styles.iconSlot, { transform: [{ scale: pop }] }]}>
        {/* A true crossfade: the outline's opacity is 1-active, the filled icon's is active,
            so exactly one is ever visible once settled (at active 0 or 1) and only mid-tap do
            both partially show, which is the crossfade itself, not a bug. Earlier the outline
            layer had no opacity animation at all, so both icons stayed fully visible, stacked,
            once a tab was selected — that's the "duplicate icon" this fixes. */}
        <Animated.View style={[styles.iconLayer, { opacity: active.interpolate({ inputRange: [0, 1], outputRange: [1, 0] }) }]}>
          <NavIcon name={icon} filled={false} size={24} />
        </Animated.View>
        <Animated.View style={[styles.iconLayer, { opacity: active }]}>
          <NavIcon name={icon} filled size={24} />
        </Animated.View>
      </Animated.View>
      <AnimatedText
        style={[styles.label, { opacity: active.interpolate({ inputRange: [0, 1], outputRange: [0.72, 1] }), fontWeight: focused ? '700' : '600' }]}
        numberOfLines={1}
      >
        {label}
      </AnimatedText>
    </PressableScale>
  );
}

const useStyles = makeStyles(() => ({
  wrap: { position: 'absolute', left: 0, right: 0, bottom: 0, alignItems: 'center' },
  bar: {
    width: '100%',
    maxWidth: MAX_CONTENT_WIDTH,
    // The app's fixed dark canvas colour — this bar keeps it regardless of the selected
    // colour theme, per the nav redesign spec's exact reference.
    backgroundColor: '#17111F',
    borderTopLeftRadius: RADIUS.lg,
    borderTopRightRadius: RADIUS.lg,
    // Clips the travelling glow/underline to the bar's shape.
    overflow: 'hidden',
  },
  row: { height: BAR_ROW_HEIGHT, flexDirection: 'row', alignItems: 'stretch' },
  indicatorLayer: { position: 'absolute', top: 0, left: 0, right: 0, bottom: 0 },
  glow: { position: 'absolute', top: GLOW_TOP, left: 0, height: GLOW_HEIGHT },
  underline: { position: 'absolute', top: UNDERLINE_TOP, left: 0, height: UNDERLINE_HEIGHT },
  itemLayout: { flex: 1 },
  item: { flex: 1, alignItems: 'center', justifyContent: 'center', gap: ITEM_GAP, minHeight: SIZE.touch },
  iconSlot: { width: ICON_SIZE, height: ICON_SIZE, alignItems: 'center', justifyContent: 'center' },
  iconLayer: { position: 'absolute', alignItems: 'center', justifyContent: 'center' },
  label: { fontSize: 11, lineHeight: LABEL_LINE_HEIGHT, color: 'rgba(255,255,255,0.78)' },
}));
