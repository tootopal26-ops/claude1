<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Structural guards for the Admin/Staff design system (docs/design-system.md):
 * every page uses design tokens rather than raw colors, the MINI MAX palette
 * (no font picker, but a Light/Dark Day-Night mode — see resources/css/
 * themes.css) defines the full token set for both themes, and its text/
 * surface/brand pairings meet WCAG AA in both.
 */
class AdminUiDesignSystemTest extends TestCase
{
    /**
     * Tokens the palette must define (themes.css).
     */
    private const array REQUIRED_TOKENS = [
        '--mm-bg', '--mm-bg-2', '--mm-sidebar', '--mm-surface', '--mm-surface-2', '--mm-surface-3',
        '--mm-border', '--mm-border-strong',
        '--mm-fg', '--mm-fg-2', '--mm-fg-3',
        '--mm-brand', '--mm-brand-hover', '--mm-brand-pressed', '--mm-brand-soft', '--mm-brand-text',
        '--mm-on-brand', '--mm-ring',
    ];

    /**
     * @return list<string>
     */
    private function themedViewFiles(): array
    {
        $files = [];

        foreach ([
            resource_path('views/livewire/admin'),
            resource_path('views/components/ui'),
            resource_path('views/components/layouts'),
            resource_path('views/errors'),
        ] as $directory) {
            foreach (File::allFiles($directory) as $file) {
                $files[] = $file->getPathname();
            }
        }

        $files[] = resource_path('views/components/error-page.blade.php');

        return $files;
    }

    public function test_views_use_theme_tokens_instead_of_raw_palette_colors(): void
    {
        $palette = '(?:slate|gray|zinc|neutral|stone|red|orange|amber|yellow|lime|green|emerald|teal|cyan|sky|blue|indigo|violet|purple|fuchsia|pink|rose)';
        $utilities = '(?:bg|text|border|ring|divide|outline|fill|stroke|accent|from|to|via|placeholder|decoration|shadow|caret)';

        $patterns = [
            "/\\b{$utilities}-{$palette}-\\d{2,3}\\b/" => 'a raw Tailwind palette color',
            "/\\b{$utilities}-(?:white|black)\\b(?!-)/" => 'raw white/black',
            '/#[0-9a-fA-F]{6}\\b/' => 'a hex color',
        ];

        $offenders = [];

        foreach ($this->themedViewFiles() as $path) {
            $contents = File::get($path);

            foreach ($patterns as $pattern => $label) {
                if (preg_match_all($pattern, $contents, $matches)) {
                    $offenders[] = str_replace(base_path().'/', '', $path).': '.$label.' ('.implode(', ', array_unique($matches[0])).')';
                }
            }
        }

        $this->assertSame([], $offenders, "Use design tokens (bg-surface, text-fg-2, border-line, bg-brand ...) so the palette stays centralized:\n".implode("\n", $offenders));
    }

    public function test_views_use_the_confirm_dialog_not_native_wire_confirm(): void
    {
        $offenders = [];

        foreach ($this->themedViewFiles() as $path) {
            if (str_contains(File::get($path), 'wire:confirm')) {
                $offenders[] = str_replace(base_path().'/', '', $path);
            }
        }

        $this->assertSame([], $offenders, 'Use <x-ui.button confirm="..."> instead of wire:confirm: '.implode(', ', $offenders));
    }

    public function test_pages_that_flash_a_status_or_are_redirected_to_after_one_render_the_flash(): void
    {
        $needsFlash = [];
        $files = collect(File::allFiles(app_path('Livewire/Admin')));
        $classOf = fn ($file) => 'App\\Livewire\\Admin\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());

        foreach ($files as $file) {
            $php = File::get($file->getPathname());

            if (! str_contains($php, "->flash('status'")) {
                continue;
            }

            // A shared trait that flashes: every component using it must render the flash.
            if (preg_match('/^trait (\\w+)/m', $php, $trait)) {
                foreach ($files as $user) {
                    if (preg_match('/^    use '.$trait[1].';$/m', File::get($user->getPathname()))) {
                        $needsFlash[$classOf($user)] = "uses {$trait[1]}";
                    }
                }

                continue;
            }

            // A form that flashes and then redirects shows the message on the redirect target;
            // one that stays on the page must render it itself.
            if (preg_match("/redirectRoute\\(Portal::routeName\\('([^']+)'\\)/", $php, $match) && ($route = Route::getRoutes()->getByName('admin.'.$match[1]))) {
                $needsFlash[ltrim($route->getActionName(), '\\')] = "redirect target of {$file->getBasename('.php')}";
            } else {
                $needsFlash[$classOf($file)] = 'itself';
            }
        }

        $missing = [];

        foreach ($needsFlash as $class => $why) {
            // App\Livewire\Admin\Ads\AdUnits -> views/livewire/admin/ads/ad-units.blade.php
            $relative = collect(explode('\\', Str::after($class, 'App\\Livewire\\Admin\\')))->map(fn (string $part) => Str::kebab($part))->implode('/');
            $view = resource_path('views/livewire/admin/'.$relative.'.blade.php');

            if (! File::exists($view) || ! str_contains(File::get($view), '<x-ui.flash')) {
                $missing[] = class_basename($class)." ({$why}) must render <x-ui.flash />";
            }
        }

        $this->assertNotEmpty($needsFlash);
        $this->assertSame([], $missing, implode("\n", $missing));
    }

    public function test_the_palette_defines_the_full_token_set(): void
    {
        $tokens = $this->rootTokens();

        foreach (self::REQUIRED_TOKENS as $token) {
            $this->assertArrayHasKey($token, $tokens, "themes.css :root is missing {$token}");
        }
    }

    public function test_the_palette_matches_the_brand_exact_values(): void
    {
        $tokens = $this->resolvedTokens();

        // Premium White Dashboard / "Card Shadow UI" — every card-level surface is a flat,
        // fully opaque white; only the page canvas and the table-header tint differ from it.
        $this->assertSame('#f5f7fa', strtolower($tokens['--mm-bg']));
        $this->assertSame('#f0f3f7', strtolower($tokens['--mm-bg-2']));
        $this->assertSame('#ffffff', strtolower($tokens['--mm-sidebar']));
        $this->assertSame('#ffffff', strtolower($tokens['--mm-surface']));
        $this->assertSame('#ffffff', strtolower($tokens['--mm-surface-2']));
        $this->assertSame('#17243a', strtolower($tokens['--mm-fg']));
        $this->assertSame('#526176', strtolower($tokens['--mm-fg-2']));
        // --mm-fg-3 ("Muted text"/"Placeholder" #68778B in the readability-fix spec) is tuned
        // darker than that literal value — see the comment in themes.css: the literal hex
        // fails outright (~4.10:1) against the table header's own tinted background (--mm-bg-2,
        // the spec's own "Table header" color) and against the page canvas (~4.25:1), both
        // under the 4.5:1 this file's own contrast tests require.
        $this->assertSame('#5e6e82', strtolower($tokens['--mm-fg-3']));
        // --mm-brand ("Primary button" #2869B7 in the readability-fix spec) is used exactly as
        // given — it already clears 4.5:1 for white button text.
        $this->assertSame('#2869b7', strtolower($tokens['--mm-brand']));
        $this->assertSame('#397dce', strtolower($tokens['--mm-ring']));
        // --mm-success/--mm-warning/--mm-danger/--mm-info are each a darkened tint of the
        // spec's literal hex, for the same AA reason — see the comment in themes.css.
        // --mm-success-soft/-warning-soft/-danger-soft/-info-soft still anchor to the exact
        // spec hex (Success #18A68A, Warning #D89A35, Danger #E05D6F, Information #397DCE).
        $this->assertSame('#127965', strtolower($tokens['--mm-success']));
        $this->assertSame('#18a68a', strtolower($this->rgbaToken($tokens['--mm-success-soft'])[0]));
        $this->assertSame('#8c6422', strtolower($tokens['--mm-warning']));
        $this->assertSame('#d89a35', strtolower($this->rgbaToken($tokens['--mm-warning-soft'])[0]));
        $this->assertSame('#ac4855', strtolower($tokens['--mm-danger']));
        $this->assertSame('#e05d6f', strtolower($this->rgbaToken($tokens['--mm-danger-soft'])[0]));
        $this->assertSame('#306aaf', strtolower($tokens['--mm-info']));
        $this->assertSame('#397dce', strtolower($this->rgbaToken($tokens['--mm-info-soft'])[0]));

        // No glassmorphism anywhere: every "glass" surface is now fully opaque, with no blur
        // and no ambient glow — see the GLASS RETIREMENT note in themes.css.
        $this->assertSame('100%', $tokens['--mm-glass-opacity']);
        $this->assertSame('100%', $tokens['--mm-glass-float-opacity']);
        $this->assertSame('100%', $tokens['--mm-glass-hero-opacity']);
        $this->assertSame('none', $tokens['--mm-glass-filter']);
        $this->assertSame('0%', $tokens['--mm-glow-strength']);
        $this->assertSame('0%', $tokens['--mm-glow-strength-2']);
    }

    public function test_the_palette_meets_wcag_aa_contrast_for_its_core_pairings(): void
    {
        $failures = $this->corePairingContrastFailures($this->resolvedTokens());

        $this->assertSame([], $failures, implode("\n", $failures));
    }

    public function test_the_dark_palette_overrides_the_expected_tokens_and_leaves_the_rest_inherited(): void
    {
        $dark = $this->rootTokens(":root[data-theme='dark']");

        // Only these are ever expected to differ between themes — everything else (brand hover/
        // pressed, every "*-soft" tint, gold, danger-solid, chart colors, typography, the glass
        // opacity/blur knobs, --mm-header/--mm-float) must cascade through from :root untouched;
        // see the DARK VARIANT note in themes.css for why each is safe to leave alone.
        //
        // --mm-brand is the one solid-fill token that DOES need its own dark override: the
        // readability-fix spec gives the "Primary button" a different hex per theme (#2869B7
        // light, #397DCE dark), and the dark literal fails AA for white button text the same
        // way the light one used to — see the accessibility note in themes.css.
        $expectedOverrides = [
            '--mm-bg', '--mm-bg-2', '--mm-sidebar', '--mm-surface', '--mm-surface-2', '--mm-surface-3',
            '--mm-border', '--mm-border-strong', '--mm-fg', '--mm-fg-2', '--mm-fg-3',
            '--mm-brand', '--mm-brand-soft', '--mm-brand-text', '--mm-success', '--mm-warning', '--mm-danger', '--mm-info',
            '--mm-shadow-card', '--mm-glass-shadow',
        ];

        foreach ($expectedOverrides as $token) {
            $this->assertArrayHasKey($token, $dark, "themes.css's dark selector is missing {$token}");
        }

        $light = $this->rootTokens();

        foreach ($expectedOverrides as $token) {
            $this->assertNotSame($light[$token], $dark[$token], "{$token} is identical in both themes — is this override still needed?");
        }

        // --mm-brand-hover/--mm-brand-pressed intentionally keep cascading from :root even
        // though --mm-brand itself is now overridden: a button's hover/pressed darkening
        // doesn't depend on the page background, so Light's ladder (#1F4C82 / #163A63) still
        // reads correctly as progressively darker than Dark's own #3677C4 base.
        foreach (['--mm-brand-hover', '--mm-brand-pressed', '--mm-on-brand', '--mm-ring', '--mm-gold', '--mm-danger-solid', '--mm-success-soft', '--mm-chart-blue', '--mm-font-active'] as $token) {
            $this->assertArrayNotHasKey($token, $dark, "{$token} is redundantly redeclared in the dark selector — it should just cascade from :root");
        }
    }

    public function test_the_dark_palette_meets_wcag_aa_contrast_for_its_core_pairings(): void
    {
        $failures = $this->corePairingContrastFailures($this->resolvedTokens(":root[data-theme='dark']"));

        $this->assertSame([], $failures, implode("\n", $failures));
    }

    /**
     * @param  array<string, string>  $t
     * @return list<string>
     */
    private function corePairingContrastFailures(array $t): array
    {
        $failures = [];

        $pairs = [
            ['--mm-fg', '--mm-bg'], ['--mm-fg', '--mm-surface'],
            ['--mm-fg-2', '--mm-surface'], ['--mm-fg-2', '--mm-surface-2'],
            ['--mm-fg-3', '--mm-surface'], ['--mm-fg-3', '--mm-surface-2'], ['--mm-fg-3', '--mm-surface-3'], ['--mm-fg-3', '--mm-bg'],
            // Table headers render --mm-fg-3 directly on --mm-bg-2 (app.css's .mm-table th) — a real pairing, not just a theoretical one.
            ['--mm-fg-3', '--mm-bg-2'],
            ['--mm-fg-2', '--mm-surface-3'], ['--mm-brand-text', '--mm-surface-3'], ['--mm-fg-3', '--mm-sidebar'],
            ['--mm-brand-text', '--mm-surface'], ['--mm-brand-text', '--mm-surface-2'], ['--mm-brand-text', '--mm-brand-soft'],
            // Selected rows, nav items and option cards keep their hint text readable.
            ['--mm-fg', '--mm-brand-soft'], ['--mm-fg-2', '--mm-brand-soft'], ['--mm-fg-3', '--mm-brand-soft'],
            ['--mm-on-brand', '--mm-brand'], ['--mm-on-brand', '--mm-brand-pressed'],
        ];

        foreach ($pairs as [$foreground, $background]) {
            $ratio = $this->contrast($t[$foreground], $t[$background]);

            if ($ratio < 4.5) {
                $failures[] = sprintf('%s on %s is %.2f:1 (needs 4.5:1)', $foreground, $background, $ratio);
            }
        }

        return $failures;
    }

    public function test_glass_surfaces_keep_aa_contrast_in_the_worst_case_behind_them(): void
    {
        $failures = $this->glassContrastFailures($this->resolvedTokens());

        $this->assertSame([], $failures, implode("\n", $failures));
    }

    public function test_dark_glass_surfaces_keep_aa_contrast_in_the_worst_case_behind_them(): void
    {
        $failures = $this->glassContrastFailures($this->resolvedTokens(":root[data-theme='dark']"));

        $this->assertSame([], $failures, implode("\n", $failures));
    }

    /**
     * @param  array<string, string>  $t
     * @return list<string>
     */
    private function glassContrastFailures(array $t): array
    {
        $failures = [];

        $percent = fn (string $token): float => (float) rtrim($t[$token], '%') / 100;
        $panel = $percent('--mm-glass-opacity');
        $float = $percent('--mm-glass-float-opacity');
        $glow = $percent('--mm-glow-strength') + $percent('--mm-glow-strength-2');

        // Static panels sit on the page background plus, at worst, both glows stacked.
        $behindPanel = $this->blend($t['--mm-brand'], $t['--mm-bg'], $glow);
        $panelBackground = $this->blend($t['--mm-surface'], $behindPanel, $panel);

        // Layers that overlap content can have anything behind them. The blur averages it out, so the
        // brightest large area the UI ever paints — the solid brand colour of a primary button — is
        // the worst case; glyphs and badges are small and disappear into the average.
        $menuBackground = $this->blend($t['--mm-float'], $t['--mm-brand'], $float);
        $barBackground = $this->blend($t['--mm-header'], $t['--mm-brand'], $float);
        $sidebarBackground = $this->blend($t['--mm-sidebar'], $t['--mm-brand'], $float);

        $checks = [
            'panel' => [$panelBackground, ['--mm-fg', '--mm-fg-2', '--mm-fg-3', '--mm-brand-text']],
            'menu' => [$menuBackground, ['--mm-fg', '--mm-fg-2', '--mm-fg-3', '--mm-brand-text']],
            'header/action bar' => [$barBackground, ['--mm-fg', '--mm-fg-2', '--mm-fg-3', '--mm-brand-text']],
            'sidebar' => [$sidebarBackground, ['--mm-fg', '--mm-fg-2', '--mm-fg-3', '--mm-brand-text']],
        ];

        foreach ($checks as $surface => [$background, $foregrounds]) {
            foreach ($foregrounds as $foreground) {
                $ratio = $this->contrast($t[$foreground], $background);

                if ($ratio < 4.5) {
                    $failures[] = sprintf('%s on the glass %s is %.2f:1 (needs 4.5:1)', $foreground, $surface, $ratio);
                }
            }
        }

        return $failures;
    }

    public function test_glass_has_solid_fallbacks_and_views_do_not_roll_their_own_blur(): void
    {
        $css = File::get(resource_path('css/app.css'));

        $this->assertStringContainsString('@supports not ((backdrop-filter: blur(1px))', $css, 'Glass needs a no-backdrop-filter fallback');
        $this->assertStringContainsString('prefers-reduced-transparency: reduce', $css);
        $this->assertStringContainsString('prefers-contrast: more', $css);
        $this->assertStringContainsString('forced-colors: active', $css);
        $this->assertStringContainsString('@supports (color: color-mix(', $css, 'The ambient glow must be skipped where color-mix() is unsupported');

        $offenders = [];

        foreach ($this->themedViewFiles() as $path) {
            if (preg_match('/\bbackdrop-blur|\bbackdrop-filter\b/', File::get($path))) {
                $offenders[] = str_replace(base_path().'/', '', $path);
            }
        }

        $this->assertSame([], $offenders, 'Use .mm-float / .mm-glass-bar instead of ad-hoc blur: '.implode(', ', $offenders));
    }

    public function test_mobile_glass_still_uses_its_own_shared_recipe_not_hand_rolled_alpha(): void
    {
        // The web Admin/Staff panel's own --mm-glass-* tokens used to be numerically synced
        // against mobile/src/theme/glass.ts's panel/glow/glowSoft constants here, on the premise
        // that both products' translucent "glass" surfaces shared the same opacity ratios. That
        // premise no longer holds: this pass retires Admin's glassmorphism outright (every
        // --mm-glass-* token is now permanently 100%/none/0% — see the GLASS RETIREMENT note in
        // themes.css), while mobile/src/theme/glass.ts keeps its own, separate, still-in-use
        // player-facing glass effect untouched and out of scope for this spec. There is nothing
        // left to keep in sync, so only the still-valid, product-agnostic check remains: mobile
        // must keep using its own shared recipe rather than hand-rolling hex-alpha strings.

        // `${color}e6`-style hex-alpha suffixes bypass the shared recipe; use glassPanel()/glassScrim().
        $offenders = [];

        foreach ([base_path('../mobile/app'), base_path('../mobile/src')] as $directory) {
            foreach (File::allFiles($directory) as $file) {
                if (preg_match('/\$\{[^}]+\}[0-9a-fA-F]{2}[`\'"]/', File::get($file->getPathname()))) {
                    $offenders[] = str_replace(base_path('../').'', '', $file->getPathname());
                }
            }
        }

        $this->assertSame([], $offenders, 'Use theme/glass.ts instead of hex-alpha suffixes: '.implode(', ', $offenders));
    }

    public function test_solid_button_hover_states_darken_so_text_stays_readable(): void
    {
        $tokens = $this->rootTokens();

        foreach (['--mm-danger-solid', '--mm-danger-solid-hover'] as $token) {
            $ratio = $this->contrast($tokens['--mm-on-danger'], $tokens[$token]);
            $this->assertGreaterThanOrEqual(4.5, $ratio, sprintf('--mm-on-danger on %s is %.2f:1', $token, $ratio));
        }

        // A lighter hover colour drops white text under 4.5:1, so solid brand surfaces hover to the
        // darker pressed shade instead (already covered by the pairs in the contrast test above).
        $offenders = [];

        foreach ($this->themedViewFiles() as $path) {
            if (str_contains(File::get($path), 'hover:bg-brand-hover')) {
                $offenders[] = str_replace(base_path().'/', '', $path);
            }
        }

        $this->assertSame([], $offenders, 'Use hover:bg-brand-pressed on solid brand backgrounds: '.implode(', ', $offenders));
    }

    public function test_semantic_text_meets_wcag_aa_on_surfaces_and_its_own_tint(): void
    {
        $failures = $this->semanticContrastFailures($this->resolvedTokens());

        $this->assertSame([], $failures, implode("\n", $failures));
    }

    public function test_dark_semantic_text_meets_wcag_aa_on_surfaces_and_its_own_tint(): void
    {
        $failures = $this->semanticContrastFailures($this->resolvedTokens(":root[data-theme='dark']"));

        $this->assertSame([], $failures, implode("\n", $failures));
    }

    /**
     * @param  array<string, string>  $t
     * @return list<string>
     */
    private function semanticContrastFailures(array $t): array
    {
        $failures = [];

        foreach (['success', 'warning', 'danger', 'info'] as $tone) {
            [$tintHex, $tintAlpha] = $this->rgbaToken($t["--mm-{$tone}-soft"]);

            foreach (['--mm-surface', '--mm-surface-2', '--mm-surface-3'] as $surface) {
                // Badges and alerts: the tint over the surface they sit on.
                $backgrounds = [$surface => $t[$surface], "{$tone}-soft on {$surface}" => $this->blend($tintHex, $t[$surface], $tintAlpha)];

                foreach ($backgrounds as $label => $background) {
                    $ratio = $this->contrast($t["--mm-{$tone}"], $background);

                    if ($ratio < 4.5) {
                        $failures[] = sprintf('--mm-%s on %s is %.2f:1 (needs 4.5:1)', $tone, $label, $ratio);
                    }
                }
            }
        }

        return $failures;
    }

    /**
     * The declarations of one theme selector in themes.css, unresolved (var() references kept
     * as-is). Only the tokens that selector actually redeclares — exactly like the real CSS
     * cascade, a themed selector normally overrides a handful of tokens and leaves the rest to
     * :root (see resolvedTokens(), which merges the two the way a browser would).
     *
     * @return array<string, string>
     */
    private function rootTokens(string $selector = ':root'): array
    {
        $css = preg_replace('#/\*.*?\*/#s', '', File::get(resource_path('css/themes.css')));
        preg_match('/'.preg_quote($selector, '/').'\s*\{([^{}]*)\}/', $css, $root);
        preg_match_all('/(--mm-[\w-]+)\s*:\s*([^;]+);/', $root[1] ?? '', $declarations, PREG_SET_ORDER);

        return array_column(array_map(fn (array $m): array => [$m[1], trim($m[2])], $declarations), 1, 0);
    }

    /**
     * The given theme's tokens with internal var() references resolved, so every value is a
     * usable color/rgba/percentage literal. For the dark selector, this first merges :root's own
     * declarations underneath — the same cascade a browser applies to <html data-theme="dark">,
     * which matches both selectors at once — so a token the dark block does not redeclare still
     * resolves to its (inherited) light value.
     *
     * @return array<string, string>
     */
    private function resolvedTokens(string $selector = ':root'): array
    {
        $tokens = $selector === ':root' ? $this->rootTokens() : array_merge($this->rootTokens(), $this->rootTokens($selector));

        foreach ($tokens as $name => $value) {
            if (preg_match('/^var\((--mm-[\w-]+)\)$/', $value, $reference)) {
                $tokens[$name] = $tokens[$reference[1]];
            }
        }

        return $tokens;
    }

    /**
     * "rgb(32 213 138 / 0.16)" => ['#20d58a', 0.16]
     *
     * @return array{0: string, 1: float}
     */
    private function rgbaToken(string $value): array
    {
        $this->assertSame(1, preg_match('/rgb\(\s*(\d+)\s+(\d+)\s+(\d+)\s*\/\s*([\d.]+)\s*\)/', $value, $m), "Expected an rgb(r g b / a) tint, got {$value}");

        return [sprintf('#%02x%02x%02x', $m[1], $m[2], $m[3]), (float) $m[4]];
    }

    private function contrast(string $foregroundHex, string $backgroundHex): float
    {
        $a = $this->luminance($foregroundHex);
        $b = $this->luminance($backgroundHex);

        return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
    }

    private function luminance(string $hex): float
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) === 3) {
            $hex = preg_replace('/(.)/', '$1$1', $hex);
        }

        [$r, $g, $b] = array_map(function (string $channel): float {
            $value = hexdec($channel) / 255;

            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, str_split($hex, 2));

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }

    /**
     * Source-over blend of a colour at the given opacity over another, in sRGB like a browser.
     */
    private function blend(string $foregroundHex, string $backgroundHex, float $opacity): string
    {
        $channels = fn (string $hex): array => array_map('hexdec', str_split(ltrim($hex, '#'), 2));
        [$f, $b] = [$channels($foregroundHex), $channels($backgroundHex)];

        return '#'.implode('', array_map(
            fn (int $front, int $back): string => str_pad(dechex((int) round($front * $opacity + $back * (1 - $opacity))), 2, '0', STR_PAD_LEFT),
            $f,
            $b,
        ));
    }
}
