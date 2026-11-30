import * as SecureStore from 'expo-secure-store';
import { createContext, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';
import { StyleSheet, type ImageStyle, type TextStyle, type ViewStyle } from 'react-native';

import { COLOR_THEMES, DEFAULT_COLOR_THEME, DEFAULT_FONT_FAMILY, resolveFontFamily, SEMANTIC_COLORS, type ColorTheme, type ColorThemeKey, type SemanticColors } from './tokens';

const COLOR_THEME_KEY = 'minimax_theme_color';

function isColorThemeKey(value: string | null): value is ColorThemeKey {
  return value !== null && value in COLOR_THEMES;
}

type ThemeContextValue = {
  colorThemeKey: ColorThemeKey;
  colors: ColorTheme;
  semanticColors: SemanticColors;
  /**
   * The app's one permanent font (DEFAULT_FONT_FAMILY), resolved at a given weight/style —
   * e.g. resolveFont('700') for bold text, resolveFont() for the default 400. This is what
   * src/theme/Text.tsx calls for every <Text>; there is no per-user font choice any more.
   */
  resolveFont: (fontWeight?: string | number, fontStyle?: 'normal' | 'italic') => string;
  setColorTheme: (key: ColorThemeKey) => void;
};

const ThemeContext = createContext<ThemeContextValue | undefined>(undefined);

export function ThemeProvider({ children }: { children: ReactNode }) {
  const [colorThemeKey, setColorThemeKey] = useState<ColorThemeKey>(DEFAULT_COLOR_THEME);

  useEffect(() => {
    (async () => {
      const savedColor = await SecureStore.getItemAsync(COLOR_THEME_KEY);
      if (isColorThemeKey(savedColor)) setColorThemeKey(savedColor);
    })();
  }, []);

  const value = useMemo<ThemeContextValue>(
    () => ({
      colorThemeKey,
      colors: COLOR_THEMES[colorThemeKey],
      semanticColors: SEMANTIC_COLORS,
      resolveFont: (fontWeight, fontStyle) => resolveFontFamily(DEFAULT_FONT_FAMILY, fontWeight, fontStyle),
      setColorTheme(key) {
        setColorThemeKey(key);
        void SecureStore.setItemAsync(COLOR_THEME_KEY, key);
      },
    }),
    [colorThemeKey]
  );

  return <ThemeContext.Provider value={value}>{children}</ThemeContext.Provider>;
}

export function useTheme(): ThemeContextValue {
  const context = useContext(ThemeContext);
  if (!context) {
    throw new Error('useTheme must be used within a ThemeProvider');
  }
  return context;
}

export type ThemeTokens = {
  colors: ColorTheme;
  semantic: SemanticColors;
};

/**
 * Themed replacement for a module-level StyleSheet.create: declare the
 * stylesheet once at module scope as a function of the active tokens, then
 * call the returned hook inside the component. The sheet is rebuilt only
 * when the selected theme changes, so every screen follows the Settings
 * theme picker instead of baking colors in at load time.
 *
 *   const useStyles = makeStyles(({ colors: c }) => ({ card: { backgroundColor: c.surface } }));
 *   // in the component: const styles = useStyles();
 */
type NamedStyles = Record<string, ViewStyle | TextStyle | ImageStyle>;

export function makeStyles<T extends NamedStyles>(factory: (tokens: ThemeTokens) => T & NamedStyles): () => Readonly<T> {
  return function useStyles() {
    const { colors, semanticColors } = useTheme();

    return useMemo(() => StyleSheet.create(factory({ colors, semantic: semanticColors })), [colors, semanticColors]);
  };
}
