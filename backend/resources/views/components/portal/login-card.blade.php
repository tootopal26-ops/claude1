@props(['heading', 'subtitle'])

{{--
    The one login card shared by all five portals (Admin, Manager, Worker,
    Result Updater, Customer Support) per the Arctic Glass login spec: every
    page composes this same component so the card's dimensions, typography,
    spacing, glass effect and error/loading states stay identical — only the
    heading, subtitle and each portal's own auth endpoint differ.
--}}
<div class="mm-rise w-full max-w-[420px]" style="animation-duration: 400ms">
    <div class="mm-glass rounded-[22px] p-6 sm:p-9">
        <div class="flex justify-center">
            <x-logo-asset :height="72" />
        </div>

        <h1 class="mt-5 text-balance text-center text-[1.625rem] font-bold leading-tight tracking-tight text-fg">{{ $heading }}</h1>
        <p class="mt-2 text-center text-[13px] leading-relaxed text-fg-2">{{ $subtitle }}</p>

        <x-portal.form-alert class="mt-7" />

        <form wire:submit="login" class="mt-7 space-y-4" novalidate>
            <fieldset wire:loading.attr="disabled" wire:target="login" class="grid min-w-0 gap-4">
                <div x-data x-init="if (window.matchMedia('(min-width: 1024px)').matches) $el.querySelector('input').focus()">
                    <x-ui.field id="f-username" label="Username" error="username">
                        <div class="relative">
                            <x-icon name="user" :size="17" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-fg-3" />
                            <input
                                id="f-username"
                                wire:model="username"
                                type="text"
                                autocomplete="username"
                                autocapitalize="none"
                                autocorrect="off"
                                spellcheck="false"
                                inputmode="text"
                                enterkeyhint="next"
                                required
                                aria-required="true"
                                aria-invalid="{{ $errors->has('username') ? 'true' : 'false' }}"
                                placeholder="Enter your username"
                                class="mm-control h-12 rounded-[11px] pl-10"
                            >
                        </div>
                    </x-ui.field>
                </div>

                <x-portal.login-password-field />
            </fieldset>

            <button
                type="submit"
                wire:loading.attr="disabled"
                wire:target="login"
                class="mt-6 inline-flex h-[50px] w-full items-center justify-center gap-2 rounded-[11px] bg-brand text-[15px] font-semibold text-on-brand transition-colors hover:bg-brand-pressed active:brightness-90 disabled:pointer-events-none disabled:opacity-70"
                style="box-shadow: 0 14px 28px -16px color-mix(in oklab, var(--mm-brand) 55%, transparent);"
            >
                <span wire:loading.remove wire:target="login" class="inline-flex items-center gap-2">
                    Sign In
                    <x-icon name="login" :size="17" />
                </span>
                <span wire:loading wire:target="login" class="inline-flex items-center gap-2">
                    <span class="mm-spinner" aria-hidden="true"></span>
                    Signing in&hellip;
                </span>
            </button>
        </form>

        <div class="mt-6 border-t border-line pt-5 text-center">
            <p class="inline-flex items-center gap-1.5 text-xs text-fg-3">
                <x-icon name="shield-user" :size="14" />
                Secure Staff Access
            </p>
        </div>
    </div>
</div>
