<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajukan Jadwal Ruang Rapat</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>

@php
    $inputClass = 'w-full rounded-lg border border-slate-400 bg-white px-3 py-2.5 text-base text-slate-900 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-200';
    $textFields = [
        'organizer' => ['label' => 'Unit pengguna', 'placeholder' => 'Contoh: Bagian Umum', 'maxlength' => 200],
        'title' => ['label' => 'Keperluan', 'placeholder' => 'Contoh: Rapat Koordinasi', 'maxlength' => 200],
        'requester_name' => ['label' => 'Nama pengusul', 'placeholder' => 'Nama lengkap', 'maxlength' => 100],
        'requester_phone' => ['label' => 'Nomor HP/WA', 'placeholder' => '081234567890', 'maxlength' => 20],
    ];
@endphp

<body class="min-h-screen bg-blue-50 text-slate-800" style="font-family: 'Outfit', sans-serif">
    <header class="bg-blue-900 text-white">
        <div class="mx-auto flex max-w-2xl items-center justify-between gap-4 px-4 py-4">
            <div>
                <p class="text-sm text-blue-100">RSUD Kabupaten Temanggung</p>
                <h1 class="text-xl font-bold">Ajukan Jadwal Ruang Rapat</h1>
            </div>
            <a href="{{ route('schedule') }}" class="shrink-0 rounded-full border border-blue-300 px-4 py-2 text-sm font-semibold hover:bg-blue-800">Lihat jadwal</a>
        </div>
    </header>

    <main class="mx-auto max-w-2xl space-y-4 px-4 py-6">
        @if (session('submitted'))
            <div role="status" class="rounded-xl border border-green-600 bg-green-50 p-4 text-green-900">
                <p class="font-bold">Pengajuan terkirim.</p>
                <p>Statusnya "Menunggu" sampai admin menyetujui. Admin akan menghubungi Anda lewat WhatsApp.</p>
            </div>
        @endif

        @if ($rooms->isEmpty())
            <div class="rounded-xl border border-slate-300 bg-white p-6 text-center">
                Belum ada ruang yang bisa diajukan. Silakan hubungi admin.
            </div>
        @else
            <form action="{{ route('schedule.requests.store') }}" method="POST" class="space-y-5 rounded-xl border border-slate-300 bg-white p-5 md:p-6">
                @csrf

                <div>
                    <label for="channel_id" class="mb-1 block font-semibold">Ruang</label>
                    <select id="channel_id" name="channel_id" required class="{{ $inputClass }}">
                        <option value="">Pilih ruang</option>
                        @foreach ($rooms as $room)
                            <option value="{{ $room->id }}" @selected(old('channel_id') == $room->id)>{{ $room->name }}</option>
                        @endforeach
                    </select>
                    @error('channel_id')
                        <p class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-2 gap-4 md:grid-cols-3">
                    <div class="col-span-2 md:col-span-1">
                        <label for="date" class="mb-1 block font-semibold">Tanggal</label>
                        <x-picker-field type="date" name="date" label="Tanggal" locale="id" :value="old('date')" :min="today()->format('Y-m-d')" required class="{{ $inputClass }}" />
                    </div>
                    <div>
                        <label for="start_time" class="mb-1 block font-semibold">Jam mulai</label>
                        <x-picker-field type="time" name="start_time" label="Jam mulai" locale="id" :value="old('start_time')" date="date" required class="{{ $inputClass }}" />
                    </div>
                    <div>
                        <label for="end_time" class="mb-1 block font-semibold">Jam selesai</label>
                        <x-picker-field type="time" name="end_time" label="Jam selesai" locale="id" :value="old('end_time')" date="date" after="start_time" required class="{{ $inputClass }}" />
                    </div>
                    @foreach (['date', 'start_time', 'end_time'] as $field)
                        @error($field)
                            <p class="col-span-full text-sm font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    @endforeach
                </div>

                @foreach ($textFields as $name => $field)
                    <div>
                        <label for="{{ $name }}" class="mb-1 block font-semibold">{{ $field['label'] }}</label>
                        <input id="{{ $name }}" type="{{ $name === 'requester_phone' ? 'tel' : 'text' }}" name="{{ $name }}" value="{{ old($name) }}"
                            placeholder="{{ $field['placeholder'] }}" maxlength="{{ $field['maxlength'] }}" required class="{{ $inputClass }}">
                        @if ($name === 'requester_phone')
                            <p class="mt-1 text-sm text-slate-600">Hanya dilihat admin, untuk mengabari hasil pengajuan.</p>
                        @endif
                        @error($name)
                            <p class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach

                <button type="submit" class="w-full rounded-lg bg-blue-800 px-6 py-3 text-base font-bold text-white hover:bg-blue-900 focus:outline-none focus:ring-4 focus:ring-blue-200">
                    Kirim pengajuan
                </button>
            </form>

            <x-picker-dialogs locale="id" />
        @endif
    </main>
</body>

</html>
