<?php

// The apex of APP_URL (e.g. "localhost" or "ai.minimaxwork.site") — the
// fallback root every portal subdomain is built from below when its own
// env var isn't set. See the "Portal hostnames" section near the end of
// this file.
$portalRootDomain = env('PORTAL_ROOT_DOMAIN', parse_url(env('APP_URL', 'http://localhost'), PHP_URL_HOST) ?? 'localhost');

return [

    /*
    |--------------------------------------------------------------------------
    | A note on "Admin-editable" values below
    |--------------------------------------------------------------------------
    |
    | Any value below marked "Admin-editable" can be overridden at
    | runtime from the platform_settings table — see
    | PlatformSettingsService — without a deploy. The env()-backed value
    | here is only the fallback used until an Admin ever changes it.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Wallet risk-alert threshold (coins)
    |--------------------------------------------------------------------------
    |
    | A manual wallet adjustment (add or subtract) at or above this amount
    | in a single operation raises a high-priority risk alert for review.
    |
    */
    'wallet_risk_alert_threshold' => env('MINIMAX_WALLET_RISK_ALERT_THRESHOLD', '200.00'),

    /*
    |--------------------------------------------------------------------------
    | Concurrent wallet activity threshold
    |--------------------------------------------------------------------------
    |
    | A wallet that gets this many ledger entries within this many
    | seconds raises a medium-priority risk alert for review — the row
    | lock in WalletService already makes every operation safe, this is
    | separately about flagging unusually rapid/concurrent activity
    | against one wallet (automated abuse, a race attempt) regardless of
    | whether any individual operation itself failed.
    |
    */
    'concurrent_wallet_op_threshold' => (int) env('MINIMAX_CONCURRENT_WALLET_OP_THRESHOLD', 5),
    'concurrent_wallet_op_window_seconds' => (int) env('MINIMAX_CONCURRENT_WALLET_OP_WINDOW_SECONDS', 10),

    /*
    |--------------------------------------------------------------------------
    | Suspicious withdrawal pattern threshold
    |--------------------------------------------------------------------------
    |
    | A user who submits this many withdrawal requests (of any status)
    | within this many hours raises a medium-priority risk alert — rapid
    | repeated cash-out attempts are a common fraud signal worth a second
    | look, independent of whether any individual request is itself
    | valid.
    |
    */
    'suspicious_withdrawal_count_threshold' => (int) env('MINIMAX_SUSPICIOUS_WITHDRAWAL_COUNT_THRESHOLD', 3),
    'suspicious_withdrawal_window_hours' => (int) env('MINIMAX_SUSPICIOUS_WITHDRAWAL_WINDOW_HOURS', 24),

    /*
    |--------------------------------------------------------------------------
    | Tournament join window (minutes after scheduled start)
    |--------------------------------------------------------------------------
    |
    | Joining a tournament stays open until this many minutes after its
    | scheduled_start_at (the "lobby" time, not the moment the match itself
    | begins), or until credentials are released — whichever happens first.
    |
    */
    'tournament_join_window_minutes' => (int) env('MINIMAX_TOURNAMENT_JOIN_WINDOW_MINUTES', 4),

    /*
    |--------------------------------------------------------------------------
    | Minimum-players grace period (minutes after scheduled start)
    |--------------------------------------------------------------------------
    |
    | If a tournament with a configured min_players still hasn't reached
    | that many confirmed entries this many minutes after scheduled_start_at,
    | and staff hasn't already released credentials (which overrides this
    | check), it is auto-cancelled and every paid entry is refunded.
    |
    */
    'tournament_min_players_grace_minutes' => (int) env('MINIMAX_TOURNAMENT_MIN_PLAYERS_GRACE_MINUTES', 5),

    /*
    |--------------------------------------------------------------------------
    | Automatic tournament cancellation (missing room credentials)
    |--------------------------------------------------------------------------
    |
    | If staff hasn't published both Room ID and Room Password within this many
    | minutes after scheduled_start_at, the tournament is auto-cancelled and
    | every confirmed entry's paid fee is refunded in full. Every value here is
    | also an Admin-editable platform setting (see PlatformSettingsService) —
    | these defaults only apply until an override is saved.
    |
    */
    'tournament_auto_cancel_enabled' => filter_var(env('MINIMAX_TOURNAMENT_AUTO_CANCEL_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    'tournament_credentials_grace_minutes' => (int) env('MINIMAX_TOURNAMENT_CREDENTIALS_GRACE_MINUTES', 5),

    /*
    |--------------------------------------------------------------------------
    | Tournament history retention (hours)
    |--------------------------------------------------------------------------
    |
    | A completed or cancelled tournament is hidden from the Completed history
    | (app and Admin panel) this many hours after it first entered that status.
    | Nothing is deleted — entries, results, wallet ledger entries and audit
    | logs are all kept per the existing retention policy.
    |
    */
    'tournament_history_retention_hours' => (int) env('MINIMAX_TOURNAMENT_HISTORY_RETENTION_HOURS', 24),

    /*
    |--------------------------------------------------------------------------
    | Automatic tournament generation from recurring templates
    |--------------------------------------------------------------------------
    |
    | A Manager-controlled global switch (also visible to Admin) for
    | GenerateTournamentsFromTemplatesAction, scheduled daily at exactly
    | 01:00 Asia/Kolkata (see bootstrap/app.php). Off by default would
    | silently stop every existing active recurring template from
    | generating anything, so this defaults on to match the behavior this
    | feature already had before the toggle existed.
    |
    */
    'tournament_auto_generation_enabled' => filter_var(env('MINIMAX_TOURNAMENT_AUTO_GENERATION_ENABLED', true), FILTER_VALIDATE_BOOLEAN),

    /*
    |--------------------------------------------------------------------------
    | Leaderboard reward payouts (coins)
    |--------------------------------------------------------------------------
    |
    | Credited to eligible winnings exactly once per period, when that
    | period finalizes, keyed by period type then final rank. A rank with
    | no entry here receives no reward. Change freely — only the periods
    | finalized AFTER a change pick up the new amounts.
    |
    */
    'leaderboard_rewards' => [
        'daily' => [1 => '50.00', 2 => '30.00', 3 => '20.00'],
        'weekly' => [1 => '300.00', 2 => '150.00', 3 => '100.00'],
        'monthly' => [1 => '1000.00', 2 => '500.00', 3 => '250.00'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Storage buckets
    |--------------------------------------------------------------------------
    |
    | Every uploaded file belongs to exactly one of these categories.
    | allowed_mime_types is checked against the file's actual detected
    | content type, never the client-supplied one or its extension.
    | retention_days is how long an asset may live before storage:cleanup
    | is allowed to remove it — null means it's never auto-removed. Either
    | way, an asset with a retained_reason, or tied to the subject of an
    | open (unreviewed) risk alert, is never removed automatically.
    |
    */
    'storage_buckets' => [
        'app_releases' => [
            'label' => 'Android build releases',
            'max_size_kb' => 262144,
            'allowed_mime_types' => ['application/vnd.android.package-archive', 'application/octet-stream'],
            'retention_days' => null,
            'view_permission' => 'app_releases.manage',
        ],
        'tournament_evidence' => [
            'label' => 'Tournament result evidence',
            'max_size_kb' => 8192,
            'allowed_mime_types' => ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'],
            'retention_days' => 180,
            'view_permission' => 'results.upload_attachments',
        ],
        'withdrawal_proof' => [
            'label' => 'Withdrawal payout proof',
            'max_size_kb' => 4096,
            'allowed_mime_types' => ['image/jpeg', 'image/png', 'application/pdf'],
            'retention_days' => 365,
            'view_permission' => 'withdrawals.manage',
        ],
        // Player-facing artwork. Served from the public disk so the app can load it
        // without a signed-in request; always re-encoded server-side (see
        // App\Domain\Media\ImageVariantProcessor), never stored as uploaded.
        'game_cards' => [
            'label' => 'Tournament game cards',
            'disk' => 'public',
            'max_size_kb' => 5120,
            'allowed_mime_types' => ['image/jpeg', 'image/png', 'image/webp'],
            'retention_days' => null,
            'view_permission' => 'games.manage',
        ],
        'leaderboard_banners' => [
            'label' => 'Leaderboard banners',
            'disk' => 'public',
            'max_size_kb' => 5120,
            'allowed_mime_types' => ['image/jpeg', 'image/png', 'image/webp'],
            'retention_days' => null,
            'view_permission' => 'leaderboards.manage',
        ],
        'app_intro_slides' => [
            'label' => 'App intro slides',
            'disk' => 'public',
            'max_size_kb' => 5120,
            'allowed_mime_types' => ['image/jpeg', 'image/png', 'image/webp'],
            'retention_days' => null,
            'view_permission' => 'app_intro.manage',
        ],
        // Player profile avatars. Served from the public disk, same as game cards and
        // leaderboard banners; always re-encoded to WebP server-side (see
        // App\Domain\Media\AvatarImageProcessor), never stored as uploaded, and always under
        // 1 MB at the fixed square size it is resized to — 'max_size_kb' here is just the
        // outer ceiling StorageService enforces on the already-compressed bytes it is handed.
        'avatars' => [
            'label' => 'Player profile avatars',
            'disk' => 'public',
            'max_size_kb' => 1024,
            'allowed_mime_types' => ['image/webp'],
            'retention_days' => null,
            'view_permission' => null,
        ],
        // The admin-curated gallery of pictures players can pick or buy as their avatar
        // (see App\Domain\Profile\ProfileImageService). Same processor and output format
        // as 'avatars' above, so the same size/type constraints apply.
        'profile_images' => [
            'label' => 'Profile picture gallery',
            'disk' => 'public',
            'max_size_kb' => 1024,
            'allowed_mime_types' => ['image/webp'],
            'retention_days' => null,
            'view_permission' => 'profile_images.manage',
        ],
        'staff_documents' => [
            'label' => 'Internal staff documents',
            'max_size_kb' => 10240,
            'allowed_mime_types' => ['image/jpeg', 'image/png', 'application/pdf'],
            'retention_days' => null,
            'view_permission' => 'storage.manage',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Storage quota (bytes per bucket)
    |--------------------------------------------------------------------------
    |
    | Soft limit shown on the Admin storage dashboard as a percentage-used
    | bar per bucket. Advisory only — uploads are never blocked by it.
    |
    */
    'storage_quota_bytes_per_bucket' => (int) env('MINIMAX_STORAGE_QUOTA_BYTES_PER_BUCKET', 5 * 1024 * 1024 * 1024),

    /*
    |--------------------------------------------------------------------------
    | Theme tokens
    |--------------------------------------------------------------------------
    |
    | The key is the data-theme / data-font attribute value applied to
    | <html> (see resources/css/themes.css for the actual CSS custom
    | property values, and resources/js/app.js for the switcher). Mobile
    | defines the equivalent palettes independently in
    | mobile/src/theme/tokens.ts — keep the key list and default in sync
    | by hand if either side's list changes.
    |
    */
    'theme_colors' => [
        'purple-glass' => 'Purple Glassmorphism',
        'midnight-emerald' => 'Midnight Emerald',
        'crimson-arena' => 'Crimson Arena',
        'cyber-blue' => 'Cyber Blue',
        'sunset-gold' => 'Sunset Gold',
        'royal-indigo' => 'Royal Indigo',
        'monochrome-steel' => 'Monochrome Steel',
    ],

    /*
    | Day / Night mode for the Admin and Staff panels, saved per account and
    | per portal on staff_users.theme_modes (see App\Support\ThemeMode).
    | "system" follows the device's light/dark setting.
    */
    'theme_modes' => [
        'light' => 'Light',
        'dark' => 'Dark',
        'system' => 'System default',
    ],

    'theme_mode_default' => 'dark',

    'theme_fonts' => [
        'default-sans' => 'Default Sans',
        'modern-grotesk' => 'Modern Grotesk',
        'rounded-friendly' => 'Rounded Friendly',
        'classic-serif' => 'Classic Serif',
        'technical-mono' => 'Technical Mono',
        'condensed-impact' => 'Condensed Impact',
        'elegant-display' => 'Elegant Display',
    ],

    /*
    |--------------------------------------------------------------------------
    | Backups
    |--------------------------------------------------------------------------
    |
    | Where `backup:run` (see docs/backup-restore.md) writes its
    | gzipped database dump and storage/app archive, and how many days
    | of backups it keeps before pruning the oldest. Point this at a
    | mounted volume separate from the app's own disk in production —
    | a backup that lives only on the server it protects doesn't
    | survive that server's own disk failure.
    |
    */
    'backup_path' => env('BACKUP_PATH', storage_path('app/backups')),
    'backup_retention_days' => (int) env('BACKUP_RETENTION_DAYS', 14),

    /*
    |--------------------------------------------------------------------------
    | Unlockable app sections
    |--------------------------------------------------------------------------
    |
    | The explicit registry behind Admin > Section Unlock Pricing. Only a section
    | listed here can be priced, and a listed section stays free until the Admin
    | enables a price for it — registering one changes nothing for players.
    |
    | Pricing a section is only half of making it paid: the backend must also refuse
    | its data to players who have not unlocked it, otherwise the lock would exist
    | only in the app. Put `section.unlocked:<key>` on the section's API routes (see
    | routes/api.php, where `leaderboard` is wired), and add the matching card and
    | route to mobile/src/sections.ts.
    |
    | Keys are stored in the database and sent by the app: never rename one.
    |
    */
    'unlockable_sections' => [
        'leaderboard' => [
            'title' => 'Leaderboard',
            'description' => 'Daily, weekly and monthly rankings with prize rewards.',
            'icon' => 'leaderboard',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Customer support link (Admin-editable)
    |--------------------------------------------------------------------------
    |
    | Where the app's Profile > Customer Support row takes the player. Set from
    | Admin > Customer Support (https:// or mailto: only). Empty means the app
    | says support is not available yet instead of opening anything.
    |
    */
    'support_url' => env('MINIMAX_SUPPORT_URL') ?: null,

    /*
    |--------------------------------------------------------------------------
    | Ads & Monetization (Admin-editable)
    |--------------------------------------------------------------------------
    |
    | Every ad feature ships OFF. Admin > Ads & Monetization turns them on once
    | the LevelPlay app key, ad units and the server-to-server callback are set
    | up. `ads_master_enabled` overrides everything: while it is off the app
    | requests no ads at all and no ad-based reward can be started.
    |
    | Rewards for watching ads are only ever credited after the ad network's
    | server-to-server callback for that exact claim has been verified (see
    | App\Domain\Ads\RewardedClaimService) — never from the app saying so.
    |
    | The private key LevelPlay signs those callbacks with is a secret and
    | lives only in the environment (LEVELPLAY_S2S_PRIVATE_KEY), never in the
    | database or the app.
    |
    */
    'ads_master_enabled' => (bool) env('MINIMAX_ADS_ENABLED', false),
    'ads_rewarded_enabled' => (bool) env('MINIMAX_ADS_REWARDED_ENABLED', false),
    'ads_test_mode' => (bool) env('MINIMAX_ADS_TEST_MODE', true),
    // The LevelPlay app key is public (it ships inside the app) and is set from Admin.
    'levelplay_app_key' => env('LEVELPLAY_APP_KEY') ?: null,
    // Optional bootstrap-only ad unit IDs: `ads:sync-env-units` seeds a `production` AdUnit
    // row from each of these on deploy, but only if no AdUnit of that format exists yet —
    // Admin > Ads & Monetization stays the one source of truth afterward. Leave unset to
    // configure ad units entirely from Admin instead.
    'levelplay_rewarded_ad_unit_id' => env('LEVELPLAY_REWARDED_AD_UNIT_ID') ?: null,
    'levelplay_native_ad_unit_id' => env('LEVELPLAY_NATIVE_AD_UNIT_ID') ?: null,
    'levelplay_interstitial_ad_unit_id' => env('LEVELPLAY_INTERSTITIAL_AD_UNIT_ID') ?: null,
    // Lets local QA complete a rewarded claim without a real ad network. Refused in
    // production regardless of this flag (see RewardedClaimService::simulateCompletion).
    'ads_allow_simulated_rewards' => (bool) env('MINIMAX_ADS_ALLOW_SIMULATED_REWARDS', false),
    'ads_app_open_cooldown_minutes' => 30,
    'ads_app_open_session_cap' => 1,
    // Per-format global kill switches — see AdsConfig::isPlacementActive(). All OFF by
    // default: Admin turns on only the formats it has actually configured ad units for.
    'ads_native_enabled' => false,
    'ads_banner_enabled' => false,
    'ads_interstitial_enabled' => false,
    'ads_app_open_enabled' => false,
    'levelplay_s2s_private_key' => env('LEVELPLAY_S2S_PRIVATE_KEY'),
    'rewarded_claim_ttl_minutes' => 15,

    'ads_earning_enabled' => false,
    'ads_earning_paused' => false,
    'ads_earning_user_toggle_allowed' => true,
    'ads_earning_min_deposit' => '50.00',
    'ads_earning_business_share' => '60.00',
    'ads_earning_user_share' => '40.00',
    'ads_earning_coins_per_inr' => '1.00',
    'ads_earning_daily_view_limit' => 10,
    'ads_earning_min_payout_coins' => '0.01',
    'ads_earning_settlement_day' => 1,
    'ads_earning_settlement_time' => '06:00',
    'ads_earning_timezone' => 'Asia/Kolkata',
    'ads_earning_explanation' => 'Watch eligible ads and earn coins when your activity qualifies for rewards. Your rewards are calculated from verified advertising revenue and credited to your Deposit Wallet according to Mini Max\'s reward rules.',
    'ads_earning_admin_notes' => null,

    'daily_reward_enabled' => false,
    'daily_reward_requires_ad' => true,
    'daily_reward_min_deposit' => '50.00',
    'daily_reward_min_coins' => '0.25',
    'daily_reward_max_coins' => '5.00',
    'daily_reward_title' => 'Daily Login Reward',
    'daily_reward_description' => 'Watch a short ad to claim today\'s coins. They go to your Deposit Wallet.',
    'daily_reward_starts_on' => null,
    'daily_reward_ends_on' => null,
    'daily_reward_timezone' => 'Asia/Kolkata',

    'tickets_default_free' => 1,
    'tickets_max_per_tournament' => 5,

    /*
    |--------------------------------------------------------------------------
    | Spin & Token Rewards
    |--------------------------------------------------------------------------
    |
    | The spin wheel pays out 1-5 tokens per verified rewarded ad, drawn with
    | these weights (must always sum to exactly 100 — enforced by
    | PlatformSettingsService's cross-field validation). Tokens are exchanged
    | for coins in TokenExchangeService::TIERS, which are fixed by the
    | product spec, not configurable here.
    |
    */
    'spin_enabled' => false,
    'spin_prob_1' => '80.00',
    'spin_prob_2' => '10.00',
    'spin_prob_3' => '5.00',
    'spin_prob_4' => '3.00',
    'spin_prob_5' => '2.00',

    /*
    |--------------------------------------------------------------------------
    | Referral system (Admin-editable, Admin > Referral Management)
    |--------------------------------------------------------------------------
    |
    | Off by default. Every player gets a unique referral code regardless (a harmless
    | account attribute generated at registration) — this only gates the signup entry
    | field, the Referral screen, and whether any reward is ever credited. Both reward
    | amounts are independent: see App\Domain\Referrals\ReferralService.
    |
    */
    'referral_enabled' => false,
    'referral_new_player_reward' => '0.00',
    'referral_referrer_reward' => '0.00',
    'referral_max_per_referrer' => null,

    /*
    |--------------------------------------------------------------------------
    | First deposit bonus (Admin-editable, Admin > Deposit Bonus Management)
    |--------------------------------------------------------------------------
    |
    | Off by default. Credited only after DepositService's webhook-verified payment
    | confirmation (never from a frontend success screen) — see
    | App\Domain\Payments\DepositBonusService.
    |
    */
    'deposit_bonus_enabled' => false,
    'deposit_bonus_amount' => '0.00',
    'deposit_bonus_min_deposit' => '0.00',
    'deposit_bonus_max_per_player' => null,
    'deposit_bonus_first_deposit_only' => true,

    /*
    |--------------------------------------------------------------------------
    | Portal hostnames
    |--------------------------------------------------------------------------
    |
    | Six genuinely separate hostnames, each bound by Route::domain() in its
    | own routes/*.php file (see App\Support\Portal): Main Admin and the four
    | role-scoped staff portals each get a real subdomain with its own
    | session cookie (not merely a URL path); "legacy_staff" keeps the
    | original path-based /staff/* portal alive, on the app's existing host,
    | for any pre-existing permission-preset staff account that predates the
    | four fixed roles (RolePermissions) — nothing new is created under it.
    |
    | PORTAL_ROOT_DOMAIN defaults to the apex of APP_URL so local development
    | (APP_URL=http://localhost:8000) needs no extra configuration: every
    | portal still resolves, distinguished by subdomain, once /etc/hosts (or
    | the OS equivalent) maps admin.localhost etc. back to 127.0.0.1 — see
    | docs/portals.md. In production PORTAL_ROOT_DOMAIN should be set
    | explicitly (minimaxwork.site) since APP_URL there points at the
    | existing API host (ai.minimaxwork.site), not the new portals' apex.
    |
    */
    'portal_root_domain' => $portalRootDomain,

    'portal_hosts' => [
        'admin' => env('ADMIN_PORTAL_HOST', 'admin.'.$portalRootDomain),
        'manager' => env('MANAGER_PORTAL_HOST', 'manager.'.$portalRootDomain),
        'worker' => env('WORKER_PORTAL_HOST', 'worker.'.$portalRootDomain),
        'result_maker' => env('RESULTS_PORTAL_HOST', 'results.'.$portalRootDomain),
        'customer_support' => env('SUPPORT_PORTAL_HOST', 'support.'.$portalRootDomain),
        // Not a subdomain: stays on whatever host already serves the API/app
        // (APP_URL), exactly as today. Key matches Portal::LEGACY_STAFF's
        // value ("staff"), not the "legacy_staff" name of that constant.
        'staff' => env('LEGACY_STAFF_PORTAL_HOST', $portalRootDomain),
    ],

];
