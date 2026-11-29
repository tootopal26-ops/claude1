/**
 * The app's font library: every family and weight registered with expo-font, and the logic
 * that picks the right registered file for a given family + weight + style combination.
 *
 * Source: Google Fonts (SIL Open Font License 1.1 — free to embed and ship; each family's
 * licence is kept at mobile/assets/fonts/licenses/<Family>-OFL.txt). See assets/fonts/FONTS.md
 * for the full manifest. Only each family's STATIC weight files are used — React Native has no
 * support for OpenType variable-font weight axes, so a variable font's single file would always
 * render at its default master (often Light/ExtraLight), never the weight a style actually asks
 * for. The static instances are the same type design, just split one file per exact weight,
 * which is what RN's custom-font model requires.
 *
 * Anton, Bangers, Bebas Neue and Lilita One ship as a single Regular weight only (true to the
 * original Google Fonts release) — intentionally condensed/display faces with one weight by
 * design, not a gap in this integration. That one file is used at every weight for that family;
 * RN does not fake a bolder version of a font that has none.
 */
export type FontFamilyKey = 'anton' | 'bangers' | 'bebas-neue' | 'cormorant-garamond' | 'jetbrains-mono' | 'lilita-one' | 'lora' | 'nunito' | 'space-grotesk';

/** Anton is the app's default font (requirement: "ANTON must be the default application font"). */
export const DEFAULT_FONT_FAMILY: FontFamilyKey = 'anton';

/** The weights TYPE tokens use today, plus every other weight the ZIP actually provides. */
export type FontWeightKey = '100' | '200' | '300' | '400' | '500' | '600' | '700' | '800' | '900';

const ALL_WEIGHTS: readonly FontWeightKey[] = ['100', '200', '300', '400', '500', '600', '700', '800', '900'];

type WeightFiles = Partial<Record<FontWeightKey, number>>;

type FamilyDef = {
  label: string;
  /** Upright (non-italic) weight files — every weight this family actually ships. */
  upright: WeightFiles;
  /** Italic counterparts, where the family has them. Never used today (no screen requests
   *  italic text), but registered so they're available the moment something does. */
  italic?: WeightFiles;
};

const FAMILIES: Record<FontFamilyKey, FamilyDef> = {
  anton: {
    label: 'Anton',
    upright: { '400': require('../../assets/fonts/Anton-Regular.ttf') },
  },
  bangers: {
    label: 'Bangers',
    upright: { '400': require('../../assets/fonts/Bangers-Regular.ttf') },
  },
  'bebas-neue': {
    label: 'Bebas Neue',
    upright: { '400': require('../../assets/fonts/BebasNeue-Regular.ttf') },
  },
  'lilita-one': {
    label: 'Lilita One',
    upright: { '400': require('../../assets/fonts/LilitaOne-Regular.ttf') },
  },
  'cormorant-garamond': {
    label: 'Cormorant Garamond',
    upright: {
      '300': require('../../assets/fonts/CormorantGaramond-Light.ttf'),
      '400': require('../../assets/fonts/CormorantGaramond-Regular.ttf'),
      '500': require('../../assets/fonts/CormorantGaramond-Medium.ttf'),
      '600': require('../../assets/fonts/CormorantGaramond-SemiBold.ttf'),
      '700': require('../../assets/fonts/CormorantGaramond-Bold.ttf'),
    },
    italic: {
      '300': require('../../assets/fonts/CormorantGaramond-LightItalic.ttf'),
      '400': require('../../assets/fonts/CormorantGaramond-Italic.ttf'),
      '500': require('../../assets/fonts/CormorantGaramond-MediumItalic.ttf'),
      '600': require('../../assets/fonts/CormorantGaramond-SemiBoldItalic.ttf'),
      '700': require('../../assets/fonts/CormorantGaramond-BoldItalic.ttf'),
    },
  },
  'jetbrains-mono': {
    label: 'JetBrains Mono',
    upright: {
      '100': require('../../assets/fonts/JetBrainsMono-Thin.ttf'),
      '200': require('../../assets/fonts/JetBrainsMono-ExtraLight.ttf'),
      '300': require('../../assets/fonts/JetBrainsMono-Light.ttf'),
      '400': require('../../assets/fonts/JetBrainsMono-Regular.ttf'),
      '500': require('../../assets/fonts/JetBrainsMono-Medium.ttf'),
      '600': require('../../assets/fonts/JetBrainsMono-SemiBold.ttf'),
      '700': require('../../assets/fonts/JetBrainsMono-Bold.ttf'),
      '800': require('../../assets/fonts/JetBrainsMono-ExtraBold.ttf'),
    },
    italic: {
      '100': require('../../assets/fonts/JetBrainsMono-ThinItalic.ttf'),
      '200': require('../../assets/fonts/JetBrainsMono-ExtraLightItalic.ttf'),
      '300': require('../../assets/fonts/JetBrainsMono-LightItalic.ttf'),
      '400': require('../../assets/fonts/JetBrainsMono-Italic.ttf'),
      '500': require('../../assets/fonts/JetBrainsMono-MediumItalic.ttf'),
      '600': require('../../assets/fonts/JetBrainsMono-SemiBoldItalic.ttf'),
      '700': require('../../assets/fonts/JetBrainsMono-BoldItalic.ttf'),
      '800': require('../../assets/fonts/JetBrainsMono-ExtraBoldItalic.ttf'),
    },
  },
  lora: {
    label: 'Lora',
    upright: {
      '400': require('../../assets/fonts/Lora-Regular.ttf'),
      '500': require('../../assets/fonts/Lora-Medium.ttf'),
      '600': require('../../assets/fonts/Lora-SemiBold.ttf'),
      '700': require('../../assets/fonts/Lora-Bold.ttf'),
    },
    italic: {
      '400': require('../../assets/fonts/Lora-Italic.ttf'),
      '500': require('../../assets/fonts/Lora-MediumItalic.ttf'),
      '600': require('../../assets/fonts/Lora-SemiBoldItalic.ttf'),
      '700': require('../../assets/fonts/Lora-BoldItalic.ttf'),
    },
  },
  nunito: {
    label: 'Nunito',
    upright: {
      '200': require('../../assets/fonts/Nunito-ExtraLight.ttf'),
      '300': require('../../assets/fonts/Nunito-Light.ttf'),
      '400': require('../../assets/fonts/Nunito-Regular.ttf'),
      '500': require('../../assets/fonts/Nunito-Medium.ttf'),
      '600': require('../../assets/fonts/Nunito-SemiBold.ttf'),
      '700': require('../../assets/fonts/Nunito-Bold.ttf'),
      '800': require('../../assets/fonts/Nunito-ExtraBold.ttf'),
      '900': require('../../assets/fonts/Nunito-Black.ttf'),
    },
    italic: {
      '200': require('../../assets/fonts/Nunito-ExtraLightItalic.ttf'),
      '300': require('../../assets/fonts/Nunito-LightItalic.ttf'),
      '400': require('../../assets/fonts/Nunito-Italic.ttf'),
      '500': require('../../assets/fonts/Nunito-MediumItalic.ttf'),
      '600': require('../../assets/fonts/Nunito-SemiBoldItalic.ttf'),
      '700': require('../../assets/fonts/Nunito-BoldItalic.ttf'),
      '800': require('../../assets/fonts/Nunito-ExtraBoldItalic.ttf'),
      '900': require('../../assets/fonts/Nunito-BlackItalic.ttf'),
    },
  },
  'space-grotesk': {
    label: 'Space Grotesk',
    upright: {
      '300': require('../../assets/fonts/SpaceGrotesk-Light.ttf'),
      '400': require('../../assets/fonts/SpaceGrotesk-Regular.ttf'),
      '500': require('../../assets/fonts/SpaceGrotesk-Medium.ttf'),
      '600': require('../../assets/fonts/SpaceGrotesk-SemiBold.ttf'),
      '700': require('../../assets/fonts/SpaceGrotesk-Bold.ttf'),
    },
    // Space Grotesk ships no italic cut.
  },
};

export const FONT_FAMILY_KEYS = Object.keys(FAMILIES) as FontFamilyKey[];

export function fontFamilyLabel(key: FontFamilyKey): string {
  return FAMILIES[key].label;
}

/** The registered expo-font name for one exact family + weight + style combination. */
function registeredName(key: FontFamilyKey, weight: FontWeightKey, italic: boolean): string {
  return `${key}-${weight}${italic ? '-italic' : ''}`;
}

/**
 * Every (family, weight, style) combination that actually has a file, as the flat map
 * `useFonts()` loads: { registeredName: require(...) }. Built once from FAMILIES so the
 * loader and the resolver below can never drift out of sync with each other.
 */
export const FONT_ASSETS: Record<string, number> = Object.fromEntries(
  FONT_FAMILY_KEYS.flatMap((key) => {
    const { upright, italic } = FAMILIES[key];
    const entries: [string, number][] = [];
    for (const weight of ALL_WEIGHTS) {
      if (upright[weight] !== undefined) entries.push([registeredName(key, weight, false), upright[weight]]);
      if (italic?.[weight] !== undefined) entries.push([registeredName(key, weight, true), italic[weight]]);
    }
    return entries;
  }),
);

const WEIGHT_NUM: Record<FontWeightKey, number> = { '100': 100, '200': 200, '300': 300, '400': 400, '500': 500, '600': 600, '700': 700, '800': 800, '900': 900 };

/** The nearest weight this family actually has a file for, closest numeric match first. */
function nearestAvailableWeight(key: FontFamilyKey, weight: FontWeightKey, italic: boolean): FontWeightKey {
  const files = italic ? (FAMILIES[key].italic ?? FAMILIES[key].upright) : FAMILIES[key].upright;
  if (files[weight] !== undefined) return weight;

  const target = WEIGHT_NUM[weight];
  let best: FontWeightKey = '400';
  let bestDiff = Infinity;
  for (const candidate of ALL_WEIGHTS) {
    if (files[candidate] === undefined) continue;
    const diff = Math.abs(WEIGHT_NUM[candidate] - target);
    if (diff < bestDiff) {
      best = candidate;
      bestDiff = diff;
    }
  }
  return best;
}

/**
 * The exact registered `fontFamily` string to apply for `key` at a requested `fontWeight` and
 * `fontStyle`. Always resolves to something that was really registered via FONT_ASSETS — an
 * unavailable weight (e.g. Lora at 300) falls back to the nearest weight the family ships, and
 * an unavailable italic falls back to that same weight's upright cut, so this can never ask for
 * a font that was never loaded. Platform.select is unnecessary here (unlike the old system-font
 * scaffold this replaces): a custom font's registered name is identical on iOS and Android.
 */
export function resolveFontFamily(key: FontFamilyKey, fontWeight?: string | number, fontStyle?: 'normal' | 'italic'): string {
  const normalizedWeight = normalizeWeight(fontWeight);
  const wantItalic = fontStyle === 'italic';
  const hasItalicFile = wantItalic && FAMILIES[key].italic?.[nearestAvailableWeight(key, normalizedWeight, true)] !== undefined;
  const weight = nearestAvailableWeight(key, normalizedWeight, hasItalicFile);

  return registeredName(key, weight, hasItalicFile);
}

function normalizeWeight(fontWeight?: string | number): FontWeightKey {
  if (fontWeight === undefined || fontWeight === null) return '400';
  if (fontWeight === 'normal') return '400';
  if (fontWeight === 'bold') return '700';

  const n = typeof fontWeight === 'number' ? fontWeight : parseInt(fontWeight, 10);
  if (!Number.isFinite(n)) return '400';
  // Round to the nearest hundred, clamped to the 100–900 scale every weight key covers.
  const rounded = Math.min(900, Math.max(100, Math.round(n / 100) * 100));

  return String(rounded) as FontWeightKey;
}
