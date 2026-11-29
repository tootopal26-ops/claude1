import { forwardRef, type ComponentRef } from 'react';
import { Animated, StyleSheet, Text as RNText, type TextProps, type TextStyle } from 'react-native';

import { useTheme } from './ThemeContext';

/**
 * Drop-in replacement for React Native's own `<Text>`, used everywhere in this app instead of
 * it — every screen that used to `import { Text } from 'react-native'` now imports it from here
 * instead, with no other change to its JSX. This single file is the entire mechanism behind
 * "pick a font in Settings and the whole app changes immediately": every screen's existing
 * style (fontSize, lineHeight, color, spacing — all of it) is untouched; this only ever decides
 * `fontFamily`, read live from the active Font Theme (ThemeContext → src/theme/fonts.ts) on
 * every render, so a change in Settings reaches every already-mounted screen with no restart
 * and without each screen tracking the selection itself.
 *
 * - If the caller's own style already sets a `fontFamily`, that explicit choice wins and the
 *   active theme is not consulted for this element. The only place in the app that does this is
 *   the Settings → Font Theme picker, which needs to preview each OTHER option in its own real
 *   typeface regardless of whichever theme is currently active.
 * - Otherwise, the active theme's font is resolved at this element's own `fontWeight` /
 *   `fontStyle` (read from its style prop, defaulting like RN itself does to 400 / normal) —
 *   this is what makes every weight (Regular, Medium, SemiBold, Bold, ...) actually used in the
 *   app's existing TYPE scale resolve to the right file for whichever family is selected.
 * - Either way, `fontWeight` / `fontStyle` are reset to 'normal' on the style actually sent to
 *   the native view: the correct weight/slant is already baked into the specific font FILE
 *   chosen above, and leaving the original numeric weight/italic alongside a custom font risks
 *   Android additionally trying to synthesise a fake bold/italic on top of it — visibly
 *   over-thickening or slanting glyphs that are already bold/italic in the file itself.
 */
export const Text = forwardRef<ComponentRef<typeof RNText>, TextProps>(function Text({ style, ...rest }, ref) {
  const { resolveFont } = useTheme();
  const flat: TextStyle = StyleSheet.flatten(style) ?? {};
  const fontFamily = flat.fontFamily ?? resolveFont(flat.fontWeight, flat.fontStyle);

  return <RNText ref={ref} {...rest} style={[style, { fontFamily, fontWeight: 'normal', fontStyle: 'normal' }]} />;
});

/**
 * Animated.Text is pre-bound to React Native's own Text, not whatever a file locally imports as
 * `Text` — using the real RN one would silently skip this whole font system for any animated
 * label. Use this instead anywhere a Text needs an Animated style (opacity, transform, ...).
 */
export const AnimatedText = Animated.createAnimatedComponent(Text);
