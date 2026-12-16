@props(['portal' => 'admin', 'title' => 'Sign in · Mini Max'])
<!DOCTYPE html>
{{-- Sign-in pages, like every other page, render the one fixed MINI MAX palette — no theme/font choice and no Day/Night mode. --}}
<html lang="en" data-portal="{{ $portal }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="dark">
    <meta name="theme-color" content="rgb(23, 17, 31)">
    <title>{{ $title }}</title>
    <x-font-preload />
    <x-theme-boot />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-dvh bg-app text-fg antialiased">
    {{ $slot }}
    @livewireScripts
</body>
</html>
