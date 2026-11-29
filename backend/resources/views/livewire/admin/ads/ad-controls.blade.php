<div>
    <x-ui.flash />

    <x-ui.page-header title="Ad Controls" description="Rewarded Ads switch, global ad switches and format controls." />

    @include('livewire.admin.ads._nav')

    <x-ui.card title="Rewarded Ads" class="mb-6">
        <x-slot:actions>
            <x-ui.badge :variant="$rewardedEnabled ? 'success' : 'neutral'" data-testid="rewarded-status">{{ $rewardedEnabled ? 'Enabled' : 'Disabled' }}</x-ui.badge>
        </x-slot:actions>

        <p class="max-w-3xl text-sm text-fg-2">
            Rewarded Ads allow players to voluntarily watch an advertisement and earn coins as a reward. When this feature is enabled, eligible players can watch available rewarded ads in the app. After the ad network confirms that the ad was watched successfully, the backend can credit the configured reward to the player's Deposit Wallet. Turning this feature off prevents new rewarded-ad opportunities from being offered. Rewards must never be credited just because a player opened or closed an advertisement.
        </p>

        <div class="mt-4 flex flex-wrap items-center gap-3">
            <label class="inline-flex cursor-pointer items-center gap-3">
                <span class="relative inline-flex">
                    <input
                        type="checkbox"
                        role="switch"
                        class="peer sr-only"
                        aria-label="Rewarded Ads"
                        @checked($rewardedEnabled)
                        wire:click="setRewarded({{ $rewardedEnabled ? 'false' : 'true' }})"
                        wire:loading.attr="disabled"
                        wire:target="setRewarded"
                    >
                    <span class="h-6 w-11 rounded-full border border-line-strong bg-surface-3 transition-colors peer-checked:border-brand peer-checked:bg-brand peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-(--mm-ring) peer-disabled:opacity-50"></span>
                    <span class="pointer-events-none absolute left-0.5 top-0.5 size-5 rounded-full bg-fg-2 transition-transform peer-checked:translate-x-5 peer-checked:bg-on-brand motion-reduce:transition-none"></span>
                </span>
                <span class="text-sm font-medium text-fg">{{ $rewardedEnabled ? 'Enabled' : 'Disabled' }}</span>
            </label>
            <span wire:loading wire:target="setRewarded" class="text-xs text-fg-3">Saving…</span>
        </div>

        @if ($rewardedError)
            <x-ui.alert variant="danger" class="mt-3">{{ $rewardedError }}</x-ui.alert>
        @endif

        <p class="mt-3 text-xs text-fg-3">
            Rewards are credited only from the ad network's signed server-to-server callback (LevelPlay). All ads must also be on, and each rewarded placement switched on with an ad unit, before players see an offer.
            @if ($rewardedHistory)
                Last changed by {{ $rewardedHistory->actorLabel() }} on {{ $rewardedHistory->created_at->format('d M Y, H:i') }}.
            @endif
        </p>
    </x-ui.card>

    <form wire:submit="save" novalidate>
        @error('values')<x-ui.alert variant="danger" class="mb-4">{{ $message }}</x-ui.alert>@enderror

        <x-ui.form-section title="All ads" description="The global switch overrides every placement. Off means no ad of any kind is requested.">
            @include('livewire.admin.ads._setting', ['key' => 'ads_master_enabled', 'hint' => 'Off stops every new ad request and rewarded opportunity at once. History is kept.'])
            @include('livewire.admin.ads._setting', ['key' => 'ads_test_mode', 'hint' => 'While on, every ad event is recorded as test-only and never counted as revenue. Use LevelPlay test devices / AdMob test ads.'])
            @include('livewire.admin.ads._setting', ['key' => 'levelplay_app_key', 'hint' => 'Public LevelPlay app key (it ships inside the app anyway). The server-to-server private key is set only in the server environment, never here.', 'wide' => true])
        </x-ui.form-section>

        <x-ui.form-section title="Format controls" description="A complete per-format shutdown, not just a hidden button: a format only ever runs when All ads AND this switch AND the individual placement (Placements page) are all on, with a valid ad unit. Rewarded ads has its own switch above because it is also the gate for every ad-based reward claim.">
            @include('livewire.admin.ads._setting', ['key' => 'ads_native_enabled', 'hint' => 'Leaderboard feed, tournament list feed.'])
            @include('livewire.admin.ads._setting', ['key' => 'ads_banner_enabled', 'hint' => 'Home hero, Wallet.'])
            @include('livewire.admin.ads._setting', ['key' => 'ads_interstitial_enabled', 'hint' => 'Home game-card tap, after a paid withdrawal.'])
            @include('livewire.admin.ads._setting', ['key' => 'ads_app_open_enabled', 'hint' => 'Not currently offered — the mediation SDK has no app-open format — kept here so it switches on safely the day one is added, with nothing else to change.'])
        </x-ui.form-section>

        <div class="mm-glass-bar sticky bottom-0 z-10 -mx-4 mt-2 flex items-center justify-end gap-2 border-t border-line px-4 py-3 sm:-mx-6 sm:px-6 lg:-mx-8 lg:px-8">
            <x-ui.button type="submit" loading="save" icon="check" confirm="Save these ad settings? They apply from now on." confirm-title="Save ad settings" confirm-label="Save">Save settings</x-ui.button>
        </div>
    </form>

    @include('livewire.admin.ads._history')
</div>
