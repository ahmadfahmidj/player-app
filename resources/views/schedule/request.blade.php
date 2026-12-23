<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajukan Jadwal Ruang Rapat</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/schedule-request.js'])
</head>

@php
    $inputClass = 'w-full rounded border border-gray-400 bg-white px-3 py-2.5 text-base text-gray-900 shadow-inner placeholder:text-gray-500 focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-200';
    $labelClass = 'mb-1 block text-sm font-bold text-gray-700';
    $errorClass = 'text-sm font-medium text-red-700';
    $panelClass = 'overflow-hidden rounded border border-gray-400 bg-gray-100 shadow-md';
    $panelTitleClass = 'flex items-center gap-2 border-b border-gray-400 bg-gray-200 h-11 px-4 text-xs font-bold uppercase tracking-widest text-gray-800';
    $textFields = [
        'organizer' => ['label' => 'Unit pengguna', 'placeholder' => 'Contoh: Bagian Umum', 'maxlength' => 200],
        'title' => ['label' => 'Keperluan', 'placeholder' => 'Contoh: Rapat Koordinasi', 'maxlength' => 200],
        'requester_name' => ['label' => 'Nama pengusul', 'placeholder' => 'Nama lengkap', 'maxlength' => 100],
        'requester_phone' => ['label' => 'Nomor HP/WA', 'placeholder' => '081234567890', 'maxlength' => 20],
    ];
    $choiceFields = [
        'participant_origins' => ['label' => 'Asal peserta', 'options' => \App\Support\ParticipantOrigin::cases()],
        'room_setups' => ['label' => 'Kebutuhan setting tempat khusus', 'options' => \App\Support\RoomSetup::cases()],
    ];
@endphp

<body class="min-h-screen bg-gray-200 text-gray-800 antialiased selection:bg-orange-500/30" style="font-family: 'Outfit', sans-serif">
    <header class="sticky top-0 z-10 border-b border-gray-400 bg-[#f0f0f0] shadow-sm">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-2.5">
            <div class="flex min-w-0 items-center gap-3">
                <img src="{{ asset('favicon.svg') }}" class="size-9 shrink-0" alt="">
                <div class="min-w-0">
                    <h1 class="text-lg font-bold leading-tight">Ajukan Jadwal Ruang Rapat</h1>
                    <p class="text-sm text-gray-600">RSUD Kabupaten Temanggung</p>
                </div>
            </div>
            <a href="{{ route('schedule') }}" class="shrink-0 rounded border border-gray-400 bg-gray-200 px-4 py-2 text-sm font-semibold shadow-sm transition-colors hover:bg-gray-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-orange-500">Lihat jadwal</a>
        </div>
    </header>

    <main class="mx-auto max-w-6xl space-y-4 px-4 py-6">
        @if (session('submitted'))
            <div role="status" class="rounded border border-green-500 bg-green-100 px-4 py-3 text-green-900">
                <p class="font-bold">Pengajuan terkirim.</p>
                <p>Statusnya "Menunggu" sampai admin menyetujui. Admin akan menghubungi Anda lewat WhatsApp.</p>
            </div>
        @endif

        @if ($rooms->isEmpty())
            <div class="rounded border border-gray-400 bg-gray-100 p-6 text-center shadow-md">
                Belum ada ruang yang bisa diajukan. Silakan hubungi admin.
            </div>
        @else
            <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
                <form action="{{ route('schedule.requests.store') }}" method="POST" class="{{ $panelClass }} lg:col-span-7">
                    @csrf

                    <h2 class="{{ $panelTitleClass }}">
                        <svg class="size-4 text-orange-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 7h6M9 11h6M9 15h3M6 3h12a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1z" /></svg>
                        Data pengajuan
                    </h2>

                    <div class="space-y-5 p-4 md:p-6">
                        <div>
                            <label for="channel_id" class="{{ $labelClass }}">Ruang</label>
                            <select id="channel_id" name="channel_id" required class="{{ $inputClass }}">
                                <option value="">Pilih ruang</option>
                                @foreach ($rooms as $room)
                                    <option value="{{ $room->id }}" @selected(old('channel_id') == $room->id)>{{ $room->name }}</option>
                                @endforeach
                            </select>
                            @error('channel_id')
                                <p class="mt-1 {{ $errorClass }}">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-4 md:grid-cols-3">
                            <div class="col-span-2 md:col-span-1">
                                <label for="date" class="{{ $labelClass }}">Tanggal</label>
                                <x-picker-field type="date" name="date" label="Tanggal" locale="id" :value="old('date')" :min="today()->format('Y-m-d')" required class="{{ $inputClass }}" />
                            </div>
                            <div>
                                <label for="start_time" class="{{ $labelClass }}">Jam mulai</label>
                                <x-picker-field type="time" name="start_time" label="Jam mulai" locale="id" :value="old('start_time')" date="date" required class="{{ $inputClass }}" />
                            </div>
                            <div>
                                <label for="end_time" class="{{ $labelClass }}">Jam selesai</label>
                                <x-picker-field type="time" name="end_time" label="Jam selesai" locale="id" :value="old('end_time')" date="date" after="start_time" required class="{{ $inputClass }}" />
                            </div>
                            @foreach (['date', 'start_time', 'end_time'] as $field)
                                @error($field)
                                    <p class="col-span-full {{ $errorClass }}">{{ $message }}</p>
                                @enderror
                            @endforeach
                        </div>

                        @foreach ($textFields as $name => $field)
                            <div>
                                <label for="{{ $name }}" class="{{ $labelClass }}">{{ $field['label'] }}</label>
                                <input id="{{ $name }}" type="{{ $name === 'requester_phone' ? 'tel' : 'text' }}" name="{{ $name }}" value="{{ old($name) }}"
                                    placeholder="{{ $field['placeholder'] }}" maxlength="{{ $field['maxlength'] }}" required class="{{ $inputClass }}">
                                @if ($name === 'requester_phone')
                                    <p class="mt-1 text-sm text-gray-600">Hanya dilihat admin, untuk mengabari hasil pengajuan.</p>
                                @endif
                                @error($name)
                                    <p class="mt-1 {{ $errorClass }}">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach

                        <div>
                            <label for="participant_count" class="{{ $labelClass }}">Jumlah peserta</label>
                            <input id="participant_count" type="number" name="participant_count" value="{{ old('participant_count') }}"
                                placeholder="Contoh: 25" min="1" max="9999" step="1" inputmode="numeric" required class="{{ $inputClass }}">
                            @error('participant_count')
                                <p class="mt-1 {{ $errorClass }}">{{ $message }}</p>
                            @enderror
                        </div>

                        @foreach ($choiceFields as $name => $field)
                            <fieldset data-choices="required">
                                <legend class="{{ $labelClass }}">{{ $field['label'] }} <span class="font-normal text-gray-600">(boleh pilih lebih dari satu)</span></legend>
                                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                    @foreach ($field['options'] as $option)
                                        <label class="flex cursor-pointer items-center gap-3 rounded border border-gray-400 bg-white px-3 py-2.5 text-base text-gray-900 transition-colors hover:bg-gray-50 has-checked:border-orange-600 has-checked:bg-orange-50 has-focus-visible:ring-2 has-focus-visible:ring-orange-500">
                                            <input type="checkbox" name="{{ $name }}[]" value="{{ $option->value }}" @checked(in_array($option->value, (array) old($name), true)) @if ($option === \App\Support\RoomSetup::None) data-exclusive @endif class="size-4 shrink-0 accent-orange-700 focus:outline-none">
                                            {{ $option->label() }}
                                        </label>
                                    @endforeach
                                </div>
                                @error($name)
                                    <p class="mt-1 {{ $errorClass }}">{{ $message }}</p>
                                @enderror
                                @error("{$name}.*")
                                    <p class="mt-1 {{ $errorClass }}">{{ $message }}</p>
                                @enderror
                            </fieldset>
                        @endforeach

                        <div>
                            <label for="notes" class="{{ $labelClass }}">Keterangan <span class="font-normal text-gray-600">(opsional)</span></label>
                            <textarea id="notes" name="notes" rows="3" maxlength="1000" placeholder="Contoh: butuh 2 mikrofon tambahan" class="{{ $inputClass }}">{{ old('notes') }}</textarea>
                            @error('notes')
                                <p class="mt-1 {{ $errorClass }}">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit" class="w-full cursor-pointer rounded bg-orange-700 px-6 py-3 text-base font-bold text-white shadow transition-colors hover:bg-orange-800 focus:outline-none focus-visible:ring-4 focus-visible:ring-orange-300">
                            Kirim pengajuan
                        </button>
                    </div>
                </form>

                <section aria-labelledby="bookings-title" class="{{ $panelClass }} lg:sticky lg:top-20 lg:col-span-5">
                    <div class="{{ $panelTitleClass }}">
                        <svg class="size-4 text-orange-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z" /></svg>
                        <h2 id="bookings-title">Jadwal terisi</h2>
                        <span id="bookings-room" class="ml-auto truncate rounded border border-gray-300 bg-gray-50 px-2 py-0.5 text-xs font-semibold normal-case tracking-normal text-gray-600">Semua ruang</span>
                    </div>
                    <ul id="bookings" class="divide-y divide-gray-200 bg-white lg:max-h-[calc(100vh-12rem)] lg:overflow-y-auto">
                        @foreach ($bookings as $booking)
                            @php
                                $isPending = $booking->status === \App\Support\EventScheduleStatus::Pending;
                            @endphp
                            <li data-rooms="{{ $booking->channels->pluck('id')->implode(' ') }}" @class(['border-l-4 px-4 py-3', 'border-l-yellow-400' => $isPending, 'border-l-green-600' => ! $isPending])>
                                <div class="flex items-start justify-between gap-3">
                                    <p class="font-bold">{{ $booking->starts_at->locale('id')->translatedFormat('l, d M Y') }}</p>
                                    <span @class(['shrink-0 rounded border px-2 py-0.5 text-xs font-bold', 'border-yellow-400 bg-yellow-100 text-yellow-800' => $isPending, 'border-green-300 bg-green-100 text-green-800' => ! $isPending])>{{ $isPending ? 'Menunggu' : 'Terjadwal' }}</span>
                                </div>
                                <p class="font-semibold tabular-nums">{{ $booking->timeRange() }}, {{ $booking->roomNames() }}</p>
                                <p class="text-sm text-gray-600">{{ $booking->title }}{{ $booking->organizer ? " ({$booking->organizer})" : '' }}</p>
                            </li>
                        @endforeach
                    </ul>
                    <p id="bookings-empty" role="status" @class(['bg-white px-4 py-8 text-center text-gray-600', 'hidden' => $bookings->isNotEmpty()])>Belum ada jadwal terisi.</p>
                    <p class="border-t border-gray-400 bg-gray-200 px-4 py-2 text-sm text-gray-600">Pilih waktu di luar jadwal ini agar tidak bentrok.</p>
                </section>
            </div>

            <x-picker-dialogs accent="orange" locale="id" />
        @endif
    </main>
</body>

</html>
