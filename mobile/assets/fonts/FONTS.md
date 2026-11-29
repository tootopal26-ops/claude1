# Font library — manifest

Nine font families, supplied by the project owner as a ZIP of Google Fonts downloads
(`fonts_30MB.zip`). Every family's **static** per-weight files are shipped here; each family's
top-level `*-VariableFont_wght.ttf` (and `*-Italic-VariableFont_wght.ttf`) from the ZIP was left
out — React Native has no support for OpenType variable-font weight axes, so a variable file
always renders at its default master (often Light or ExtraLight) no matter which weight a style
asks for. The `static/` per-weight instances are the same type design, just split one file per
exact weight, which is what RN's custom-font model actually needs.

Registration, weight/style resolution, and the font theme list are all in
`mobile/src/theme/fonts.ts` — this file only documents what was shipped and where it came from.

## Source and licence

All nine families are published by Google Fonts under the **SIL Open Font License, Version
1.1** — free to embed, modify and ship inside this app, including as part of a commercial
product, with no royalty and no requirement to open-source the app itself. Each family's licence
text is kept verbatim at `licenses/<Family>-OFL.txt` for the compliance record; none of it is
required at runtime.

## Families

| Family | Weights shipped | Italic? | Default use |
|---|---|---|---|
| **Anton** | Regular (400) only | No | **App default** — every screen, unless the player picks a different Font Theme |
| Bangers | Regular (400) only | No | Font Theme option |
| Bebas Neue | Regular (400) only | No | Font Theme option |
| Lilita One | Regular (400) only | No | Font Theme option |
| Cormorant Garamond | Light, Regular, Medium, SemiBold, Bold (300–700) | Yes, all 5 weights | Font Theme option |
| JetBrains Mono | Thin, ExtraLight, Light, Regular, Medium, SemiBold, Bold, ExtraBold (100–800) | Yes, all 8 weights | Font Theme option |
| Lora | Regular, Medium, SemiBold, Bold (400–700) | Yes, all 4 weights | Font Theme option |
| Nunito | ExtraLight, Light, Regular, Medium, SemiBold, Bold, ExtraBold, Black (200–900) | Yes, all 8 weights | Font Theme option |
| Space Grotesk | Light, Regular, Medium, SemiBold, Bold (300–700) | No italic cut exists for this family | Font Theme option |

Anton, Bangers, Bebas Neue and Lilita One are display/condensed faces that Google Fonts itself
ships in a single weight — that is the original release, not a gap in this integration. A style
that asks one of these families for a heavier or lighter weight than Regular still renders in
that one file; React Native cannot synthesise a weight a font never shipped.

59 `.ttf` files in total (~11 MB). Every file was verified to load (correct font-table magic
bytes, `PIL.ImageFont.truetype()` round-trip) before being committed.

## Weight fallback

A family missing a requested weight (for example Lora has no Light, Cormorant Garamond has no
Thin or ExtraBold) falls back to that family's nearest shipped weight rather than failing to
resolve — see `resolveFontFamily()` in `src/theme/fonts.ts`. A request for italics on Space
Grotesk (no italic cut) falls back to the upright file at the same resolved weight.

## How it is applied

`src/theme/Text.tsx` exports the `Text` (and `AnimatedText`) component every screen renders
instead of React Native's own — it reads the active Font Theme from `ThemeContext` and resolves
the right registered font at the element's own weight/style on every render, so a Font Theme
change reaches every mounted screen immediately, with no restart. `app/_layout.tsx` loads every
font via `useFonts(FONT_ASSETS)` before the app renders, and themes the native Stack header
(`headerTitleStyle`) separately, since React Navigation's header renders outside the `Text`
wrapper's reach. Settings → Font Theme is the picker; selection persists via the existing
`expo-secure-store`-backed `ThemeContext` (same mechanism the Colour Theme picker already used).
