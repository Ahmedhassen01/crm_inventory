@props(['name', 'label', 'checked' => false])

@php
    $id = $attributes->get('id') ?? $name;
@endphp

<label for="{{ $id }}" class="flex items-start gap-2.5 text-sm text-slate-600">
    <input
        type="checkbox"
        name="{{ $name }}"
        id="{{ $id }}"
        value="1"
        @checked(old($name, $checked))
        {{ $attributes->merge(['class' => 'mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500']) }}
    >
    <span>{{ $label }}</span>
</label>

@error($name)
    <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
@enderror
