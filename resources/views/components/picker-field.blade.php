@props(['type', 'name', 'label', 'value' => null, 'min' => null, 'date' => null, 'after' => null, 'locale' => null])

@php
    $title = __('Select :field', ['field' => mb_strtolower($label)], $locale);
@endphp

{{-- "date" is the id of the date a time belongs to. "after" is the id of the field this one has to follow. --}}
<div class="relative">
    <input id="{{ $name }}" type="text" name="{{ $name }}" value="{{ $value }}" aria-label="{{ $label }}"
        data-{{ $type }}-field data-title="{{ $title }}"
        @if ($min) data-min="{{ $min }}" @endif
        @if ($date) data-date="{{ $date }}" @endif
        @if ($after) data-after="{{ $after }}" @endif
        placeholder="{{ $type === 'date' ? 'dd/mm/yyyy' : '--:--' }}" maxlength="{{ $type === 'date' ? 10 : 5 }}"
        inputmode="numeric" autocomplete="off" {{ $attributes->class('pr-11') }}>
    <button type="button" data-picker-open="{{ $name }}" aria-label="{{ $title }}"
        class="absolute inset-y-0 right-0 flex w-11 cursor-pointer items-center justify-center rounded-lg text-slate-600 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-500">
        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            @if ($type === 'date')
                <rect x="3" y="5" width="18" height="16" rx="2" /><path d="M3 10h18M8 3v4M16 3v4" />
            @else
                <circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 2" />
            @endif
        </svg>
    </button>
</div>
