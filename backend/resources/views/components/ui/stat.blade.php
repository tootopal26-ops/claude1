@props(['label', 'value', 'hint' => null, 'icon' => null, 'href' => null, 'tone' => 'neutral', 'coin' => false, 'size' => 'sm'])

@php
    $iconTone = [
        'neutral' => 'bg-app-2 text-fg-2',
        'brand' => 'bg-brand-soft text-brand-text',
        'success' => 'bg-success-soft text-success',
        'warning' => 'bg-warning-soft text-warning',
        'danger' => 'bg-danger-soft text-danger',
        'info' => 'bg-info-soft text-info',
        'violet' => 'bg-chart-violet/15 text-chart-violet',
    ][$tone] ?? 'bg-app-2 text-fg-2';
    $tag = $href ? 'a' : 'div';
    // "lg" matches the Arctic Glass spec's Dashboard KPI cards ("Filled icon in a tinted 44px
    // icon container"); every other <x-ui.stat> usage keeps the original compact size.
    $iconBox = $size === 'lg' ? 'size-11' : 'size-8';
    $iconPx = $size === 'lg' ? 20 : 16;
    // "lg" KPI cards (dashboards) read at a larger value size per the Card Shadow
    // UI spec; every other <x-ui.stat> usage keeps the original compact size.
    $valueSize = $size === 'lg' ? 'text-[28px]' : 'text-2xl';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class(['flex min-w-0 flex-col gap-2 rounded-[14px] border border-line bg-surface p-4 shadow-card', 'transition-colors hover:border-line-strong hover:bg-surface-2' => $href]) }}>
    <div class="flex items-center justify-between gap-3">
        <p class="truncate text-xs font-medium text-fg-3">{{ $label }}</p>
        @if ($icon)
            <span class="flex {{ $iconBox }} shrink-0 items-center justify-center rounded-lg {{ $iconTone }}"><x-icon :name="$icon" :size="$iconPx" /></span>
        @endif
    </div>
    <p class="flex items-center gap-2 {{ $valueSize }} font-semibold tabular-nums tracking-tight text-fg">@if ($coin)<x-coin-asset :size="22" />@endif{{ $value }}</p>
    @if ($hint)<p class="text-xs leading-snug text-fg-3">{{ $hint }}</p>@endif
</{{ $tag }}>
