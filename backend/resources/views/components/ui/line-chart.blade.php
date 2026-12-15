@props([
    'data', // array{daily: list<array<string, mixed>>, weekly?: list<...>, monthly?: list<...>}
    'series', // list<array{key: string, label: string, color: string}>
    'granularity' => true,
    'emptyTitle' => 'Nothing to chart yet',
    'emptyDescription' => 'There is no data in this range.',
])

@php
    $hasData = ! empty($data['daily'] ?? []);
    $chartId = 'mmchart-'.\Illuminate\Support\Str::random(8);
@endphp

<div {{ $attributes }} x-data="mmLineChart(@js($data), @js($series), {{ $granularity ? 'true' : 'false' }})">
    @if (! $hasData)
        <x-ui.empty-state icon="leaderboard" :title="$emptyTitle" :description="$emptyDescription" />
    @else
        @if ($granularity)
            <div class="mb-3 flex flex-wrap gap-2">
                <template x-for="opt in ['daily', 'weekly', 'monthly']" :key="opt">
                    <button
                        type="button"
                        x-show="data[opt] && data[opt].length"
                        @click="g = opt"
                        :class="g === opt ? 'bg-brand text-on-brand' : 'border border-line-strong text-fg hover:bg-surface-2'"
                        class="h-8 rounded-lg px-3 text-xs font-medium capitalize transition-colors"
                        x-text="opt"
                    ></button>
                </template>
            </div>
        @endif

        <div class="relative h-56 w-full">
            {{-- Fixed, individually-bound <path> elements rather than x-for: a <template> inside
                 <svg> does not clone reliably across the SVG namespace in every browser. --}}
            <svg viewBox="0 0 100 100" preserveAspectRatio="none" class="h-full w-full overflow-visible">
                <line x1="0" :y1="zeroY()" x2="100" :y2="zeroY()" stroke="currentColor" class="text-line-strong" stroke-width="0.5" vector-effect="non-scaling-stroke" />
                @foreach ($series as $line)
                    <path :d="path('{{ $line['key'] }}')" fill="none" stroke="{{ $line['color'] }}" stroke-width="2" vector-effect="non-scaling-stroke" x-show="visible['{{ $line['key'] }}']" />
                @endforeach
            </svg>
        </div>

        <div class="mt-3 flex flex-wrap gap-x-4 gap-y-2 text-xs">
            @foreach ($series as $line)
                <label class="inline-flex cursor-pointer select-none items-center gap-1.5">
                    <input type="checkbox" x-model="visible['{{ $line['key'] }}']" class="sr-only">
                    <span class="size-2.5 rounded-sm" style="background-color: {{ $line['color'] }}" :class="visible['{{ $line['key'] }}'] ? '' : 'opacity-30'"></span>
                    <span :class="visible['{{ $line['key'] }}'] ? 'text-fg' : 'text-fg-3 line-through'">{{ $line['label'] }}</span>
                </label>
            @endforeach
        </div>
    @endif
</div>

@once
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('mmLineChart', (data, series, granularity) => ({
                g: 'daily',
                data,
                visible: Object.fromEntries(series.map((s) => [s.key, true])),
                get keys() {
                    return series.map((s) => s.key);
                },
                get points() {
                    return this.data[granularity ? this.g : 'daily'] ?? [];
                },
                scale() {
                    let min = 0;
                    let max = 0;
                    for (const row of this.points) {
                        for (const k of this.keys) {
                            if (!this.visible[k]) continue;
                            const v = parseFloat(row[k]);
                            min = Math.min(min, v);
                            max = Math.max(max, v);
                        }
                    }
                    if (min === max) {
                        max = min + 1;
                    }
                    const pad = (max - min) * 0.08;
                    return { min: min - pad, max: max + pad };
                },
                y(v) {
                    const { min, max } = this.scale();
                    return (100 - ((v - min) / (max - min)) * 100).toFixed(2);
                },
                path(key) {
                    const pts = this.points;
                    if (pts.length <= 1) return '';
                    return pts.map((row, i) => {
                        const x = (i / (pts.length - 1) * 100).toFixed(2);
                        return (i === 0 ? 'M' : 'L') + x + ',' + this.y(parseFloat(row[key]));
                    }).join(' ');
                },
                zeroY() {
                    const { min, max } = this.scale();
                    if (min >= 0) return '100';
                    if (max <= 0) return '0';
                    return this.y(0);
                },
            }));
        });
    </script>
@endonce
