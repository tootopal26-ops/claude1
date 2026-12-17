@props(['portal' => 'admin', 'title' => 'Sign in · Mini Max'])
<!DOCTYPE html>
{{-- Sign-in pages, like every other page, render the one fixed MINI MAX palette — no theme/font choice and no Day/Night mode. --}}
<html lang="en" data-portal="{{ $portal }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="rgb(234, 241, 248)">
    <title>{{ $title }}</title>
    <x-font-preload />
    <x-theme-boot />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="relative isolate flex min-h-dvh items-center justify-center overflow-hidden bg-app px-4 py-10 text-fg antialiased">
    {{-- A few extremely soft, blurred ambient light areas behind the card — no illustrations, no busy patterns. --}}
    <div class="pointer-events-none absolute inset-0 -z-10" aria-hidden="true">
        <div class="absolute inset-0" style="background: radial-gradient(55% 45% at 50% 28%, var(--mm-brand-soft), transparent 72%);"></div>
        <div class="absolute left-[8%] top-[10%] size-72 rounded-full opacity-70 blur-[90px]" style="background: var(--mm-surface);"></div>
        <div class="absolute bottom-[8%] right-[10%] size-80 rounded-full opacity-60 blur-[100px]" style="background: var(--mm-brand-soft);"></div>
    </div>

    {{ $slot }}
    @livewireScripts
</body>
</html>
