@props(['accent' => 'blue', 'locale' => null])

@php
    $place = fn (int $step, float $radius): string => sprintf(
        'left: %.2f%%; top: %.2f%%',
        50 + $radius * sin(deg2rad($step * 30)),
        50 - $radius * cos(deg2rad($step * 30)),
    );
    $accentClass = [
        'blue' => '[--picker:var(--color-blue-800)] [--picker-dark:var(--color-blue-900)] [--picker-line:var(--color-blue-200)] [--picker-soft:var(--color-blue-50)]',
        'orange' => '[--picker:var(--color-orange-600)] [--picker-dark:var(--color-orange-700)] [--picker-line:var(--color-orange-200)] [--picker-soft:var(--color-orange-50)]',
    ][$accent];
    $focusClass = 'cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-(--picker) focus-visible:ring-offset-1';
    $dialogClass = "{$accentClass} m-auto w-80 max-w-[calc(100vw-1rem)] rounded-2xl bg-white p-5 text-base text-slate-800 shadow-2xl backdrop:bg-slate-900/60";
    $boxClass = 'rounded-xl bg-slate-100 py-2 text-center font-bold tabular-nums text-slate-700 selection:bg-transparent focus:outline-none data-active:bg-(--picker) data-active:text-white';
    $numberClass = 'absolute flex size-9 -translate-1/2 items-center justify-center rounded-full tabular-nums data-disabled:text-slate-300 data-selected:font-bold data-selected:text-white';
    $dayClass = "{$focusClass} mx-auto flex size-9 items-center justify-center rounded-full tabular-nums hover:bg-(--picker-line) data-today:font-bold data-today:text-(--picker) data-today:ring-1 data-today:ring-(--picker) data-disabled:cursor-not-allowed data-disabled:text-slate-300 data-disabled:hover:bg-transparent data-selected:bg-(--picker) data-selected:font-bold data-selected:text-white data-selected:hover:bg-(--picker)";
    $hintClass = 'mt-3 min-h-5 text-center text-sm font-medium text-red-700';
    $cancelClass = "{$focusClass} rounded-lg border border-slate-400 px-4 py-2 font-semibold hover:bg-slate-100";
    $submitClass = "{$focusClass} rounded-lg bg-(--picker) px-4 py-2 font-bold text-white hover:bg-(--picker-dark) disabled:cursor-not-allowed disabled:bg-slate-300";
    $messages = [
        'dateFormat' => __('Enter the date as dd/mm/yyyy, for example 31/12/2026.', [], $locale),
        'datePast' => __('The date cannot be before today.', [], $locale),
        'dateOrder' => __('The end date cannot be before the start date.', [], $locale),
        'dateHint' => __('Choose :date or later.', [], $locale),
        'timeFormat' => __('Enter the time in 24-hour format, for example 08:30.', [], $locale),
        'timeOrder' => __('The end time must be after the start time.', [], $locale),
        'timeHint' => __('Choose a time after :time.', [], $locale),
    ];
@endphp

<dialog id="calendar-picker" aria-labelledby="calendar-picker-title" data-locale="{{ str_replace('_', '-', $locale ?? app()->getLocale()) }}" data-messages="{{ json_encode($messages) }}" class="{{ $dialogClass }}">
    <form method="dialog" novalidate>
        <h2 id="calendar-picker-title" data-picker-title class="font-bold"></h2>

        <input type="text" data-calendar-box aria-label="{{ __('Date', [], $locale) }}" placeholder="dd/mm/yyyy" maxlength="10" inputmode="numeric" autocomplete="off" class="{{ $boxClass }} mt-3 w-full text-4xl" data-active>

        <div class="mt-4 rounded-2xl border border-(--picker-line) bg-(--picker-soft) p-2">
            <div class="flex items-center justify-between">
                <button type="button" data-calendar-move="-1" aria-label="{{ __('Previous month', [], $locale) }}" class="{{ $focusClass }} rounded-full p-2 hover:bg-(--picker-line) disabled:invisible">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 6-6 6 6 6" /></svg>
                </button>
                <p data-calendar-month aria-live="polite" class="font-bold"></p>
                <button type="button" data-calendar-move="1" aria-label="{{ __('Next month', [], $locale) }}" class="{{ $focusClass }} rounded-full p-2 hover:bg-(--picker-line)">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6" /></svg>
                </button>
            </div>
            <div class="grid grid-cols-7 py-1 text-center text-xs font-semibold text-slate-500" aria-hidden="true">
                @foreach (range(0, 6) as $weekday)
                    <span data-calendar-weekday @class(['text-red-600' => $weekday === 0])></span>
                @endforeach
            </div>
            <div data-calendar-days class="grid grid-cols-7 text-sm">
                @foreach (range(1, 42) as $cell)
                    <button type="button" class="{{ $dayClass }}"></button>
                @endforeach
            </div>
        </div>

        <p data-picker-hint role="status" class="{{ $hintClass }}"></p>

        <div class="mt-2 flex items-center gap-2">
            <button type="button" data-calendar-today class="{{ $focusClass }} mr-auto rounded-lg px-2 py-2 font-semibold text-(--picker) hover:bg-(--picker-soft)">{{ __('Today', [], $locale) }}</button>
            <button type="button" data-picker-cancel class="{{ $cancelClass }}">{{ __('Cancel', [], $locale) }}</button>
            <button type="submit" class="{{ $submitClass }}">{{ __('Select', [], $locale) }}</button>
        </div>
    </form>
</dialog>

<dialog id="clock-picker" aria-labelledby="clock-picker-title" class="{{ $dialogClass }}">
    <form method="dialog" novalidate>
        <h2 id="clock-picker-title" data-picker-title class="font-bold"></h2>

        <div class="mt-3 flex items-center justify-center gap-3">
            <input type="text" data-clock-box="hour" aria-label="{{ __('Hour', [], $locale) }}" maxlength="2" inputmode="none" autocomplete="off" class="{{ $boxClass }} w-24 text-5xl">
            <span class="text-4xl font-bold" aria-hidden="true">:</span>
            <input type="text" data-clock-box="minute" aria-label="{{ __('Minute', [], $locale) }}" maxlength="2" inputmode="none" autocomplete="off" class="{{ $boxClass }} w-24 text-5xl">
        </div>

        <div data-clock-dial aria-hidden="true" class="relative mx-auto mt-5 size-64 cursor-pointer touch-none rounded-full border border-(--picker-line) bg-(--picker-soft) select-none">
            <div data-clock-hand class="absolute bottom-1/2 left-1/2 w-0.5 origin-bottom -translate-x-1/2 bg-(--picker)">
                <span class="absolute top-0 left-1/2 size-9 -translate-1/2 rounded-full bg-(--picker)"></span>
            </div>
            <span class="absolute top-1/2 left-1/2 size-2.5 -translate-1/2 rounded-full bg-(--picker)"></span>

            <div data-clock-face="hour">
                @foreach (range(1, 12) as $hour)
                    <span data-value="{{ $hour }}" class="{{ $numberClass }} text-base" style="{{ $place($hour, 42) }}">{{ $hour }}</span>
                    <span data-value="{{ ($hour + 12) % 24 }}" class="{{ $numberClass }} text-sm" style="{{ $place($hour, 27) }}">{{ sprintf('%02d', ($hour + 12) % 24) }}</span>
                @endforeach
            </div>
            <div data-clock-face="minute" hidden>
                @foreach (range(0, 11) as $step)
                    <span data-value="{{ $step * 5 }}" class="{{ $numberClass }} text-base" style="{{ $place($step, 42) }}">{{ sprintf('%02d', $step * 5) }}</span>
                @endforeach
            </div>
        </div>

        <p data-picker-hint role="status" class="{{ $hintClass }}"></p>

        <div class="mt-2 flex items-center gap-2">
            <button type="button" data-clock-keyboard aria-pressed="false" aria-label="{{ __('Type the time', [], $locale) }}" title="{{ __('Type the time', [], $locale) }}" class="{{ $focusClass }} mr-auto rounded-lg p-2 text-slate-600 hover:bg-slate-100 aria-pressed:bg-(--picker-line) aria-pressed:text-(--picker)">
                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="6" width="20" height="12" rx="2" /><path d="M6 10h.01M10 10h.01M14 10h.01M18 10h.01M8 14h8" /></svg>
            </button>
            <button type="button" data-picker-cancel class="{{ $cancelClass }}">{{ __('Cancel', [], $locale) }}</button>
            <button type="submit" class="{{ $submitClass }}">{{ __('Select', [], $locale) }}</button>
        </div>
    </form>
</dialog>

@vite('resources/js/date-time-picker.js')
