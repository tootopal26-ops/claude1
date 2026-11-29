# Ads, rewards and Ads Earning — setup and operations

How Mini Max's ads work, what has to be configured outside this repository before any
real ad or reward runs, and how the weekly Ads Earning settlement is operated.

**Status when this was written:** the code and tests are in place; the admin pages this
doc originally described have since been removed entirely (section 5). No real ad has
been served, no LevelPlay callback has been received, and no ad revenue exists — the
LevelPlay, AdMob and Unity Ads accounts and keys still have to be created and entered
(sections 3–5), and the reward callback has to be confirmed with LevelPlay's test
callback (section 4.3). Everything ships switched **off**.

---

## 1. How it fits together

| Piece | Where | What it does |
|---|---|---|
| Mediation SDK | `unity-levelplay-mediation` 9.3.0 (mobile) | Loads rewarded, interstitial, banner and native ads; LevelPlay picks between AdMob and Unity Ads. |
| Build plugin | `mobile/plugins/withLevelPlay.js` | Adds the Unity Ads and AdMob adapters and the AdMob App ID at EAS build time. |
| App wrapper | `mobile/src/ads/` | `sdk.native.ts` (LevelPlay), `sdk.ts` (no-SDK fallback: web, Expo Go), `AdsContext.tsx` (consent, config, the one rewarded flow, interstitial caps), `AdSlot.tsx` (labelled banner/native slots), `DailyRewardPopup.tsx`. |
| Configuration | **No admin UI.** `config/minimax.php` / `.env` for global switches; `AdUnit`, `AdPlacement`, `AdRevenueReport`, `AdSettlementBatch` models directly (tinker or a script) for everything else. | Served to the app by `GET /api/v1/ads/config` (public values only). |
| Rewarded claims | `app/Domain/Ads/RewardedClaimService.php` | The only way any ad reward is granted (below). |
| Reward callback | `GET /api/ads/levelplay/callback` | LevelPlay's signed server-to-server (S2S) callback. The **only** thing that completes a claim. |
| Settlement | `app/Domain/Ads/AdSettlementService.php`, `CreditAdSettlementJob` | The weekly Ads Earning revenue share. |
| Telemetry | `POST /api/v1/ads/events` → `ad_events` | Requests, loads, no-fills, impressions, errors and the SDK's revenue *estimate*. Analytics only — never pays anyone. |

### 1.1 The rewarded flow (tickets, daily reward, Ads Earning, redeem codes, campaigns)

1. The app asks the server to open a claim for one purpose (`POST /api/v1/ads/claims`).
   The server checks every rule for that purpose first (tournament open and not full,
   deposits at the minimum, not already claimed today, campaign budget…) and returns a
   claim token.
2. The app passes `"mm" + token` to `LevelPlay.setDynamicUserId()` and shows one rewarded ad.
3. When the player finishes the ad, LevelPlay calls the S2S callback with that user ID,
   a unique event ID and a signature. The server verifies the signature, locks the claim,
   records the provider event ID under a unique index (a replayed or duplicated callback
   can't apply twice) and applies the reward once, through the existing wallet ledger
   with an idempotency key.
4. The app polls the claim (`GET /api/v1/ads/claims/{token}`) and shows the result only
   once the server says `verified`. Closing the ad early, a load failure or a no-fill
   grants nothing. Nothing the app sends — including LevelPlay's client-side
   `onAdRewarded` — can complete a claim.

### 1.2 Reward models (one ad never earns twice)

| Placement | Reward | Model |
|---|---|---|
| `tournament_ticket` | One ticket toward a free tournament (`tournament_ad_tickets`, unique per claim). Earning every ticket only unlocks Join. | Fixed (non-coin) |
| `daily_login` | Today's daily reward, drawn on the server within the configured range, unique per player per day (Asia/Kolkata). | Fixed |
| `redeem_verification` | The redeem code's coins, after an atomic reservation of the code. | Fixed |
| `rewarded_general` | A reward campaign's stated coins (daily limit, optional budget). | **Model B** |
| `ads_earning` | One *unit* toward the weekly revenue share. No coins per ad. | **Model A** |

Ad rewards and the daily reward are credited to the **Deposit** balance (never the
withdrawable Winnings balance), as ledger types `daily_login_reward`,
`ad_campaign_reward` and `ads_earning_reward`. Redeem codes keep their existing deposit
credit.

### 1.3 Conflicts with provider capabilities or policy, and what was built instead

* **Paying players for viewing ads** is allowed by Google's policies only through
  rewarded inventory. So Ads Earning shares only the **Ads Earning rewarded placement's**
  revenue. Banner, native and interstitial impressions never earn anyone anything.
* **Per-user revenue isn't trustworthy.** LevelPlay's impression-level revenue reaches
  the server only as the app's own report, which a modified client can forge. Ads Earning
  therefore uses a transparent aggregate model: the provider-reported, Admin-finalized
  revenue of the Ads Earning placement for the week is split by verified units.
* **App-open ads:** the LevelPlay React Native plugin 9.3.0 has no app-open format. The
  `app_open` placement exists, marked *not supported*, and can't be switched on. An
  interstitial at launch was deliberately not used as a substitute.
* **"Full-screen native" after a withdrawal:** no such format exists in the SDK. The
  closest supported full-screen format, an **interstitial**, is used — at most once per
  withdrawal, only after the server has marked it **paid**, only within 72 hours of the
  payout, and never as a condition of the payout.

---

## 2. Environment variables

Server (`backend/.env` on the server — never in git):

| Variable | Default | Notes |
|---|---|---|
| `MINIMAX_ADS_ENABLED` | `false` | Initial value of "All ads"; Admin overrides it. |
| `MINIMAX_ADS_REWARDED_ENABLED` | `false` | Initial value of "Rewarded Ads"; Admin overrides it. |
| `MINIMAX_ADS_TEST_MODE` | `true` | While on, every ad event is recorded as test-only and excluded from revenue and analytics. |
| `LEVELPLAY_APP_KEY` | — | Public LevelPlay app key (Admin can also set it). |
| `LEVELPLAY_S2S_PRIVATE_KEY` | — | **Secret.** The private key set on LevelPlay's S2S callback. Without it every callback is refused. |
| `LEVELPLAY_REWARDED_AD_UNIT_ID` | — | Optional. Bootstraps one rewarded ad unit from this ID — see 2.1. |
| `LEVELPLAY_NATIVE_AD_UNIT_ID` | — | Optional. Bootstraps one native ad unit from this ID — see 2.1. |
| `LEVELPLAY_INTERSTITIAL_AD_UNIT_ID` | — | Optional. Bootstraps one interstitial ad unit from this ID — see 2.1. |
| `MINIMAX_ADS_ALLOW_SIMULATED_REWARDS` | `false` | Local QA only (section 7). Ignored when `APP_ENV=production`. |

### 2.1 Bootstrapping ad units from the environment (optional)

There is no admin page left to enter ad unit IDs (section 5), so for a rewarded, native
or interstitial unit, setting `LEVELPLAY_REWARDED_AD_UNIT_ID`,
`LEVELPLAY_NATIVE_AD_UNIT_ID` and/or `LEVELPLAY_INTERSTITIAL_AD_UNIT_ID` and running

```
php artisan ads:sync-env-units
```

creates one `production`-environment `AdUnit` of that format from the env value, **only
if no ad unit of that format exists yet**. It never overwrites or replaces one that
already exists, and it never enables a placement or switches ads on — see section 5 for
how those now have to be done directly. Safe to run on every deploy: a second run with
the same (or no) env values changes nothing. There is no banner-format env var — create
a banner `AdUnit` row directly (tinker or a migration/seeder).

Mobile build (EAS secrets or the build shell — never in git):

| Variable | Notes |
|---|---|
| `LEVELPLAY_ADMOB_APP_ID` | The AdMob App ID (`ca-app-pub-…~…`). Without it the AdMob adapter is left out of the build (Google's SDK would stop the app at launch otherwise). |
| `LEVELPLAY_USE_ADMOB_TEST_APP_ID=1` | Development builds only: uses Google's public sample App ID (test ads only). |

No ad unit ID, app key or secret is hard-coded in the app: ad unit IDs come from the
server's `/ads/config`, and only for placements Admin switched on.

---

## 3. LevelPlay, AdMob and Unity Ads accounts

1. **LevelPlay** (Unity Ads monetization dashboard): create the Android app with package
   `com.minimax.esports`. Note the **app key**.
2. **Ad units** in LevelPlay — one per format you will use: rewarded, interstitial,
   banner, native. Note each **ad unit ID**.
3. **AdMob**: create the app and its ad units; link AdMob as a network in LevelPlay and
   map the AdMob ad units to the LevelPlay ad units. Note the **AdMob App ID**.
4. **Unity Ads**: enable it as a network in LevelPlay and map its placements.
5. **Placements** (optional, for per-placement capping and reporting in LevelPlay):
   create LevelPlay placements named exactly like Mini Max's placement keys —
   `tournament_ticket`, `daily_login`, `ads_earning`, `redeem_verification`,
   `rewarded_general`, `home_game_card`, `withdrawal_success`, `home_hero`,
   `home_between`, `tournament_feed`, `leaderboard_feed`, `wallet_profile`. The app
   passes these names when showing an ad.
6. **Test devices**: add your test phones in LevelPlay (and AdMob) so they receive test
   ads. Never click your own live ads.

### 3.1 Adapter versions

`withLevelPlay.js` pins the Unity Ads adapter 5.15.0 and AdMob adapter 5.19.0 for the
mediation SDK 9.6.1 that plugin 9.3.0 uses. Before every release build, check them
against LevelPlay's **adapter compatibility table** for that SDK version, and run
LevelPlay's **Integration Test Suite** (`LevelPlay.launchTestSuite()`) on a debug build.
They have not been verified on a device from this repository: the cloud environment it
was built in could not reach Google's Maven repository or run an Android emulator.

---

## 4. Server-to-server reward callback

### 4.1 Configure it in LevelPlay

For the rewarded ad units, enable **server-to-server callbacks** and set:

* **Callback URL:** `https://<your-domain>/api/ads/levelplay/callback`
* **Private key:** a long random string; put the same value in `LEVELPLAY_S2S_PRIVATE_KEY`.

The endpoint is a `GET`, rate-limited, and acknowledges a valid callback with
`{eventId}:OK` (also for a duplicate delivery, so LevelPlay stops retrying). Anything
unsigned, forged or older than 48 hours is refused with HTTP 403 and logged.

### 4.2 What the server checks

Query parameters `appUserId`, `rewards`, `eventId`, `timestamp`, `signature`;
`signature` must equal `md5(timestamp . eventId . appUserId . rewards . privateKey)`.
`appUserId` must be `"mm"` + a 32-hex claim token opened by the server.

### 4.3 Confirm it before going live (required)

This parameter set and signature order follow ironSource/LevelPlay's documented S2S
format, but the documentation could not be reached while this was built. Before
enabling production rewards:

1. Set the URL and key in the dashboard and press **Send test callback**.
2. There is no admin page left to read this from — check the latest `AdCallbackLog` row
   instead (`AdCallbackLog::latest('id')->first()`, or query by `outcome`/`signature`).
   A matching implementation logs the test with *signature valid* (outcome
   `unknown_claim`, because a test callback carries no real claim). A mismatch shows
   `bad_signature` or `missing_parameters` — compare the parameter names in the logged
   payload with `LevelPlayCallbackVerifier` and adjust it. It fails closed: a mismatch is
   refused, never accepted.

---

## 5. Going live, step by step

**The entire Ads & Monetization admin section has been removed** — every page listed
below (Overview, Ad Controls, Ad Units, Placements, Revenue Reports, Weekly Settlements,
Reward Campaigns, Tournament Tickets, User Ad Activity, Verification Logs, Audit Log) is
gone, along with its routes and sidebar entries. Nothing underneath was touched: the
`minimax.ads_*` config keys, the settings catalog and its cross-field validation (e.g.
revenue shares and spin odds must total 100%), every ads/settlement database table and
model, `AdSettlementService`, `AdsEarningService`, `AdsAnalytics`, and the player-facing
`/api/v1/ads*` and `/api/ads/levelplay/callback` endpoints all still exist and still run
exactly as before. **There is simply no page left to drive any of it from** — every step
below that used to be a click in Admin now has to be done directly, with `php artisan
tinker` or a one-off script, by someone with server/database access:

1. **Ad units:** `AdUnit::create([...])` with its format, environment and
   `levelplay_ad_unit_id` (or `php artisan ads:sync-env-units`, section 2.1).
2. **Placements:** `AdPlacement::where('key', '...')->update(['is_enabled' => true,
   'ad_unit_id' => ...])`. Feed placements take `feed_interval`; interstitials take a
   daily cap and cooldown — see the `ad_placements` migration for every column.
3. **Global switches:** `config(['minimax.ads_master_enabled' => true, ...])` was how the
   old Ad Controls page worked, but config set this way doesn't persist — use
   `PlatformSettingsService::set('ads_master_enabled', true, $actor)` (same for
   `ads_rewarded_enabled`, `ads_test_mode`, `levelplay_app_key`, and the per-format
   switches) so it's saved and audit-logged the same way the admin page used to do it.
   Test on a registered test device: each reward type should produce a `verified`
   `AdCallbackLog` row (section 4.3).
4. Set `ads_test_mode` off only for the production release. While it is on, nothing is
   counted as revenue.
5. Optional: reward campaigns (`AdRewardCampaign` model) and tournament tickets
   (settings `tickets_default_free` / `tickets_max_per_tournament`, and each
   `Tournament`'s own `required_ad_tickets`).

Turning any switch off only stops new opportunities. Earned rewards, tickets, history
and settlements are never touched.

Spin & Token Rewards, the Ads Earning revenue-share rules (eligibility, shares,
conversion rate, settlement schedule), and Daily Login Rewards were already not
configurable from any admin panel before this (their admin pages were removed earlier).
Spin, Ads Earning and Daily Login Rewards were all also removed from the player app —
none of the three is player-facing anymore. **General ad serving (banner, native,
interstitial, rewarded — tournament tickets, redeem-code verification, reward
campaigns, withdrawal-success) is still live in the app if `ads_master_enabled` is on**,
and now has no admin UI at all: nobody can see fill rates or SDK errors, add or rotate a
LevelPlay ad unit ID, enable/disable a placement, review revenue, calculate or credit a
weekly settlement, apply a settlement correction, look up one player's ad activity, read
a verification log, or see the ads audit trail, except by server/database access as
above. If ads should not run without that oversight, set `ads_master_enabled` to `false`
(`PlatformSettingsService::set('ads_master_enabled', false, $actor)`) before relying on
this being unattended.

---

## 6. Weekly Ads Earning settlement

The week runs from the `ads_earning_settlement_day`/`ads_earning_settlement_time`
settings (default Monday 06:00, Asia/Kolkata). `ads:maintain` (every 5 minutes) still
opens each finished week as a **pending** `AdSettlementBatch` — that scheduled command
was not touched. **There is no Weekly Settlements page anymore**, so every step below
needs `php artisan tinker` (or a one-off script) calling `AdSettlementService` directly:

1. Record that week's LevelPlay-reported revenue for the **Ads Earning** placement
   (USD), with its source: `AdRevenueReport::create([...'placement_key' =>
   'ads_earning', 'status' => 'estimated', ...])`, then update `status` to `finalized`
   once the provider's figure is final. Two finalized reports can't cover the same
   days; a wrong one should be marked `disputed` (excluded) and re-entered.
2. `app(AdSettlementService::class)->calculate($batch, $usdToInrRate, $rateSource,
   $actor)`. Recorded on the batch: shares, rate and source and time, coin conversion
   and policy version.
   * business = revenue × business % (default 60%); players' pool = revenue − business
   * pool in INR = pool × rate; pool in coins = INR × coins per INR 1
   * a player's coins = pool in coins × their units ÷ all units, truncated to 0.01
   * fixed-point decimal throughout (bcmath); the rounding remainder and allocations
     below the minimum payout are recorded on the batch, not paid.
3. Review the allocations (`AdSettlementAllocation::where('ad_settlement_batch_id',
   $batch->id)->get()`), then `app(AdSettlementService::class)->credit($batch, $actor)`
   — a queued, unique job credits each allocation with the idempotency key
   `ads_earning:{batch}:{player}`; a failed credit can be retried the same way, and
   running it again never pays twice. The finalized revenue reports the batch used are
   recorded on it. A completed batch is read-only.
4. **Corrections** (for example the provider revises a week's revenue): on a completed
   batch, `app(AdSettlementService::class)->adjust($allocation, $signedCoins, $reason,
   $actor)` — `$reason` must be 5–255 characters. Each adjustment is its own row and its
   own ledger entry through the wallet's audited manual adjustment (risk alert above the
   configured threshold; a deduction that would take the Deposit balance negative is
   refused). The player's history then shows the week as *Adjusted* with the reason and
   the ledger reference — this part of the player-facing API was not touched.

**This is the part of the admin removal with the clearest real-money impact.** Any
week's Ads Earning revenue that was still owed to players when this change shipped will
not be calculated or credited unless someone runs the steps above by hand; `ads:maintain`
keeps opening pending batches, but nothing finalizes or pays them anymore without
server/database access.

A **unit** is one rewarded ad on the Ads Earning placement, verified by the S2S callback,
by a player who had Ads Earning switched on, had successful deposits of at least the
minimum (default 50, from provider-confirmed deposit orders only) and was within the
daily limit — decided once, when the callback is verified. Switching on later never adds
past ads; switching off never removes them.

---

## 7. Local QA without an ad SDK

The web preview and Expo Go have no LevelPlay native module, so the app falls back to
"no ad available". For local testing only, set `MINIMAX_ADS_ALLOW_SIMULATED_REWARDS=true`
on a **non-production** server: the app then shows a clearly labelled "Test ad — QA only"
dialog instead of an ad, and "Finish test ad" completes the claim through the same
server path as a callback (`verification_method = simulated`). Simulated completions are
excluded from every Admin figure and counted separately. The endpoint returns 404 in
production whatever the variable says.

---

## 8. Permissions

`ads.view` and `ads.manage` still exist as assignable staff permissions (Staff >
Permission Presets), but with the Ads & Monetization section removed, no route or
component checks either of them anymore — assigning them to a staff account currently
has no effect.

A change made the old way (through `PlatformSettingsService::set()` or
`AdSettlementService`) is still audit-logged with the acting staff member, time,
previous and new value, exactly as before — there is simply no dedicated Ads Audit Log
page left to browse it on; read the `audit_logs` table directly, or use the general
**Audit Log** page (Admin > Audit Log), which is not ads-specific and still shows every
administrative action across the whole app, ads included.

---

## 9. Deploying this change

```
cd backend
php artisan migrate --force          # ads tables, placement catalog, ads.view / ads.manage
php artisan schedule:list            # ads:maintain must be listed
```

A queue worker must be running (docs/deployment.md §4) for settlements to credit.
Then build a new Android app with EAS (the LevelPlay native module and the build plugin
are new) — an older build simply never shows ads.

Optional, if `LEVELPLAY_REWARDED_AD_UNIT_ID` / `LEVELPLAY_NATIVE_AD_UNIT_ID` /
`LEVELPLAY_INTERSTITIAL_AD_UNIT_ID` are set in `.env` (see §2.1):

```
php artisan ads:sync-env-units
```
