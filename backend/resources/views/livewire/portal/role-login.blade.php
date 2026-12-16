{{--
    Shared sign-in page for the three centered role-scoped staff portals
    (Worker, Result Updater, Customer Support) — same MINI MAX visual
    language as every other portal's login (glass card, password field,
    rise-in animation), but each portal's own hostname, own copy, own
    decorative motif reflecting what that role actually does, and nothing
    linking back to any other portal: a Worker account has no reason to be
    shown the way to the Admin or Manager sign-in page. Manager gets its
    own split-layout view (manager-login.blade.php) instead of this one,
    since it's the broadest of the four roles.
--}}
<div class="mm-portal relative isolate min-h-dvh overflow-hidden bg-app">
    <div class="pointer-events-none absolute inset-0 -z-10" aria-hidden="true">
        <div class="absolute inset-0" style="background: radial-gradient(55% 45% at 50% -5%, color-mix(in oklab, var(--mm-brand) 13%, transparent), transparent 72%), radial-gradient(40% 35% at 0% 100%, color-mix(in oklab, var(--mm-brand) 7%, transparent), transparent 75%);"></div>

        <x-dynamic-component :component="'portal.'.$motif.'-motif'" />
    </div>

    <main id="main" class="mx-auto flex min-h-dvh w-full max-w-2xl flex-col items-center px-5 py-8 sm:py-12">
        <x-portal.brand :size="42" :tag="$tag" class="mm-rise" />

        <header class="mt-10 text-center sm:mt-14">
            <p class="mm-eyebrow mm-rise" style="--mm-delay: 80ms">{{ $eyebrow }}</p>
            <h1 class="mm-rise mt-4 text-balance text-[2.25rem] font-semibold leading-[1.08] tracking-tight text-fg sm:text-5xl" style="--mm-delay: 140ms">{{ $heading }}</h1>
            <p class="mm-rise mx-auto mt-4 max-w-md text-base leading-relaxed text-fg-2" style="--mm-delay: 220ms">{{ $subtitle }}</p>
        </header>

        <section class="mt-9 w-full max-w-md" aria-labelledby="signin-title">
            <div class="mm-glass mm-rise rounded-2xl p-6 sm:p-8" style="--mm-delay: 260ms">
                <p class="inline-flex items-center gap-2 rounded-full border border-line-strong bg-surface-2 px-3 py-1 text-[0.6875rem] font-semibold uppercase tracking-[0.2em] text-fg-2">
                    <x-icon name="users" :size="12" class="text-brand-text" /> {{ $badgeLabel }}
                </p>
                <h2 id="signin-title" class="mt-5 text-xl font-semibold tracking-tight text-fg">Sign in</h2>
                <p class="mt-1 text-sm text-fg-2">Use the credentials your administrator gave you.</p>

                <x-portal.form-alert class="mt-5" />

                <form wire:submit="login" class="mt-5 space-y-5" novalidate>
                    <fieldset wire:loading.attr="disabled" wire:target="login" class="grid min-w-0 gap-5">
                        <div x-data x-init="if (window.matchMedia('(min-width: 1024px)').matches) $el.querySelector('input').focus()">
                            <x-ui.input label="Username" wire:model="username" type="text" autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" inputmode="text" enterkeyhint="next" required class="h-11" />
                        </div>

                        <x-portal.password-field />
                    </fieldset>

                    <x-ui.button type="submit" size="lg" class="w-full" loading="login">{{ $buttonLabel }}</x-ui.button>
                </form>
            </div>
        </section>

        <div class="mm-rise mt-auto pt-10 text-center text-xs text-fg-3" style="--mm-delay: 380ms">
            <p>Authorized Mini Max staff only · Every action matters</p>
        </div>
    </main>
</div>
