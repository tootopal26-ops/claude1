@props(['label' => 'Password', 'model' => 'password'])

@php
    $id = 'f-'.$model;
    $hasError = $errors->has($model);
@endphp

{{--
    Password input for the Arctic Glass login card: a left lock icon, a right
    show/hide toggle (a real button — keyboard reachable, announces its
    state), per the login spec's exact input treatment.
--}}
<div x-data="{ show: false }">
    <x-ui.field :id="$id" :label="$label" :error="$model">
        <div class="relative">
            <x-icon name="lock" :size="17" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-fg-3" />
            <input
                id="{{ $id }}"
                wire:model="{{ $model }}"
                :type="show ? 'text' : 'password'"
                type="password"
                autocomplete="current-password"
                autocapitalize="none"
                autocorrect="off"
                spellcheck="false"
                enterkeyhint="go"
                aria-required="true"
                aria-invalid="{{ $hasError ? 'true' : 'false' }}"
                @if ($hasError) aria-describedby="{{ $id }}-error" @endif
                placeholder="Enter your password"
                {{ $attributes->class('mm-control h-12 rounded-[11px] pl-10 pr-12') }}
            >
            <button
                type="button"
                @click="show = ! show"
                :aria-pressed="show.toString()"
                :aria-label="show ? 'Hide password' : 'Show password'"
                aria-label="Show password"
                aria-pressed="false"
                class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-[11px] text-fg-3 transition-colors hover:text-fg"
            >
                <x-icon name="eye" :size="18" x-show="! show" />
                <x-icon name="eye-off" :size="18" x-show="show" x-cloak />
            </button>
        </div>
    </x-ui.field>
</div>
