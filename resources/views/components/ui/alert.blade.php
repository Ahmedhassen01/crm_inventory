@props(['tone' => 'info', 'dismissible' => false])

@php
    $tones = [
        'success' => ['bg-emerald-50 border-emerald-200 text-emerald-800', 'check'],
        'error' => ['bg-rose-50 border-rose-200 text-rose-800', 'warning'],
        'warning' => ['bg-amber-50 border-amber-200 text-amber-800', 'warning'],
        'info' => ['bg-sky-50 border-sky-200 text-sky-800', 'info'],
    ];

    [$classes, $icon] = $tones[$tone] ?? $tones['info'];
@endphp

<div
    @if ($dismissible)
        x-data="{ show: true }" x-show="show" x-transition
    @endif
    {{ $attributes->merge(['class' => 'flex items-start gap-3 rounded-lg border px-4 py-3 text-sm '.$classes]) }}
>
    <x-icon :name="$icon" class="mt-0.5 h-5 w-5 shrink-0" />
    <div class="flex-1">{{ $slot }}</div>
    @if ($dismissible)
        <button type="button" @click="show = false" class="shrink-0 opacity-60 transition hover:opacity-100" aria-label="Dismiss">
            <x-icon name="close" class="h-4 w-4" />
        </button>
    @endif
</div>
