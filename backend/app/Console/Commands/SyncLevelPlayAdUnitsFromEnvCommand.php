<?php

namespace App\Console\Commands;

use App\Models\AdUnit;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Bootstraps ad units from environment variables. There is no admin UI left for ad units,
 * placements or any other ads/monetization configuration (see docs/ads-monetization.md), so
 * this command — plus direct database access — is the only remaining way to get a LevelPlay
 * ad unit ID into the system.
 *
 * For each of the rewarded, native and interstitial formats, if LEVELPLAY_*_AD_UNIT_ID is
 * set and no ad unit of that format exists yet, creates one (is_active = true). It never
 * overwrites or replaces an ad unit that already exists, and it never enables a placement or
 * turns ads on: those need a direct database change now. Safe to run on every deploy; a
 * second run with the same or no env vars changes nothing.
 */
#[Signature('ads:sync-env-units')]
#[Description('Create LevelPlay ad units from LEVELPLAY_REWARDED_AD_UNIT_ID / LEVELPLAY_NATIVE_AD_UNIT_ID / LEVELPLAY_INTERSTITIAL_AD_UNIT_ID when none of that format exist yet')]
class SyncLevelPlayAdUnitsFromEnvCommand extends Command
{
    /** Ad unit format => the minimax config key holding its env-provided ad unit ID. */
    private const array CONFIG_KEY_BY_FORMAT = [
        'rewarded' => 'levelplay_rewarded_ad_unit_id',
        'native' => 'levelplay_native_ad_unit_id',
        'interstitial' => 'levelplay_interstitial_ad_unit_id',
    ];

    public function handle(): int
    {
        foreach (self::CONFIG_KEY_BY_FORMAT as $format => $configKey) {
            $adUnitId = config("minimax.{$configKey}");

            if (! is_string($adUnitId) || $adUnitId === '') {
                $this->line(ucfirst($format).' — no ad unit ID configured, skipping.');

                continue;
            }

            if (AdUnit::where('format', $format)->where('environment', 'production')->exists()) {
                $this->line(ucfirst($format).' — an ad unit already exists; it was left untouched.');

                continue;
            }

            $unit = AdUnit::create([
                'name' => 'Env-configured '.$format.' unit',
                'format' => $format,
                'environment' => 'production',
                'levelplay_ad_unit_id' => $adUnitId,
                'is_active' => true,
            ]);

            $this->line(ucfirst($format)." — created ad unit #{$unit->id} ({$adUnitId}).");
        }

        $this->line('Placements are never auto-enabled by this command — there is no admin page for this anymore, so enabling a placement and assigning it an ad unit now needs a direct database change.');

        return self::SUCCESS;
    }
}
