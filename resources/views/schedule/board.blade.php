<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Penggunaan Ruang Rapat</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    {{-- Plain CSS on purpose: this page runs on Smart TV browsers that do not support the Tailwind v4 output. --}}
    <style>
        :root {
            --window: #f0f0f0;
            --desktop: #e5e7eb;
            --line: #9ca3af;
            --line-soft: #d1d5db;
            --ink: #1f2937;
            --muted: #4b5563;
            --accent: #f97316;
            --accent-dark: #c2410c;
            --accent-soft: #fff7ed;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        html { font-size: 14px; }

        body {
            font-family: 'Outfit', 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: var(--ink);
            background: var(--desktop);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        svg.icon {
            width: 1.5em;
            height: 1.5em;
            flex-shrink: 0;
            fill: none;
            stroke: currentColor;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .header { background: var(--window); border-bottom: 1px solid var(--line); box-shadow: 0 1px 3px rgba(31, 41, 55, 0.15); }
        .brand { display: flex; align-items: center; padding: 0.9rem 1.25rem 0.5rem; }
        .brand img { height: 3.25rem; width: auto; max-width: 9rem; object-fit: contain; margin-right: 0.9rem; }
        .brand-name { font-size: 1.25rem; font-weight: 800; line-height: 1.15; }
        .brand-motto { font-size: 0.95rem; font-weight: 500; color: var(--muted); margin-top: 0.2rem; }
        .header-title { padding: 0 1.25rem; font-size: 1.15rem; font-weight: 700; line-height: 1.25; }
        .header-clock { display: flex; align-items: baseline; justify-content: space-between; padding: 0.5rem 1.25rem 0.9rem; }
        #board-date { font-size: 1.05rem; font-weight: 600; color: var(--muted); }
        #board-time { font-size: 1.7rem; font-weight: 800; line-height: 1.1; font-variant-numeric: tabular-nums; }

        #board { flex: 1 0 auto; display: flex; flex-direction: column; padding: 1rem; }

        .panel {
            background: var(--window);
            border: 1px solid var(--line);
            border-radius: 0.3rem;
            box-shadow: 0 3px 6px rgba(31, 41, 55, 0.14);
            overflow: hidden;
            margin-bottom: 1rem;
        }

        .panel-title {
            background: var(--desktop);
            border-bottom: 1px solid var(--line);
            font-size: 1rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            padding: 0.65rem 1rem;
            display: flex;
            align-items: center;
        }

        .panel-title .icon { margin-right: 0.7rem; color: var(--accent-dark); }

        .chip {
            background: #f9fafb;
            border: 1px solid var(--line-soft);
            border-radius: 0.25rem;
            color: var(--muted);
            font-size: 0.85em;
            font-weight: 600;
            letter-spacing: 0;
            text-transform: none;
            white-space: nowrap;
            margin-left: 1rem;
            padding: 0.15rem 0.6rem;
        }

        .request-link {
            margin-left: auto;
            background: var(--accent-dark);
            color: #fff;
            font-size: 0.95rem;
            font-weight: 700;
            letter-spacing: 0;
            text-decoration: none;
            text-transform: none;
            white-space: nowrap;
            border-radius: 0.25rem;
            padding: 0.45rem 1rem;
        }

        .request-link:hover { background: #9a3412; }
        .request-link:focus, .transport button:focus { outline: 3px solid var(--accent); outline-offset: 2px; }

        /* The room in use plays on a video screen, with the meeting's progress as the seek bar. */
        .slot { display: none; flex-direction: column; }
        .slot.is-active { display: flex; }

        .screen {
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            background: #000;
            color: #fff;
            min-height: 15rem;
            padding: 1.25rem;
            overflow: hidden;
        }

        .screen-photo { position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover; }

        .screen-shade {
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            left: 0;
            background: linear-gradient(to top, rgba(0, 0, 0, 0.92) 25%, rgba(0, 0, 0, 0.35));
        }

        .screen-door { position: absolute; right: 6%; top: 50%; color: #374151; font-size: 5rem; transform: translateY(-50%); }
        .screen-door .icon { display: block; stroke-width: 1.25; }
        .screen-text { position: relative; }
        .screen .badge { position: absolute; top: 1.25rem; left: 1.25rem; }
        .screen-room { font-size: 2.1rem; font-weight: 800; line-height: 1.1; overflow-wrap: break-word; }
        .screen-title { font-size: 1.3rem; font-weight: 600; margin-top: 0.35rem; overflow-wrap: break-word; }
        .screen-organizer { font-size: 1.1rem; color: #d1d5db; margin-top: 0.2rem; overflow-wrap: break-word; }
        .screen--idle { align-items: center; justify-content: center; text-align: center; }
        .screen--idle img { height: 5rem; width: auto; max-width: 60%; object-fit: contain; margin-bottom: 1.25rem; }
        .screen--idle p { font-size: 1.2rem; font-weight: 500; color: #d1d5db; }

        .transport { display: flex; align-items: center; flex-wrap: wrap; padding: 0.7rem 1rem; font-size: 1.05rem; font-weight: 600; font-variant-numeric: tabular-nums; }

        .transport button {
            background: var(--desktop);
            border: 1px solid var(--line);
            border-radius: 0.25rem;
            color: var(--ink);
            cursor: pointer;
            display: flex;
            font-size: 1em;
            margin-right: 0.35rem;
            padding: 0.3rem 0.6rem;
        }

        .transport button:hover { background: var(--line-soft); }
        .transport button .icon { width: 1.25em; height: 1.25em; fill: currentColor; }
        .transport-count { color: var(--muted); margin: 0 1.1rem 0 0.4rem; white-space: nowrap; }
        .seek { flex: 1; position: relative; min-width: 5rem; height: 0.5rem; margin: 0 1.1rem; background: #fff; border: 1px solid var(--line); border-radius: 0.25rem; }
        .seek-fill { position: absolute; top: 0; bottom: 0; left: 0; width: 0; max-width: 100%; background: var(--accent); border-radius: 0.2rem; }

        .seek-fill::after {
            content: '';
            position: absolute;
            top: 50%;
            right: -0.55rem;
            width: 1.1rem;
            height: 1.1rem;
            margin-top: -0.55rem;
            background: #fff;
            border: 1px solid #6b7280;
            border-radius: 50%;
            box-shadow: 0 1px 2px rgba(31, 41, 55, 0.3);
        }

        .transport-left { color: var(--accent-dark); font-weight: 700; margin-left: 1.1rem; white-space: nowrap; }
        .transport--idle { color: #6b7280; }

        .next { display: flex; padding: 1.1rem; background: #fff; }
        .next-photo { width: 34%; border: 1px solid var(--line-soft); border-radius: 0.25rem; object-fit: cover; margin-right: 1.25rem; background: var(--desktop); }
        .next-photo--empty { display: flex; align-items: center; justify-content: center; color: #6b7280; font-size: 2.75rem; min-height: 9rem; }
        .next-body { flex: 1; min-width: 0; }
        .next-room { font-size: 1.6rem; font-weight: 800; line-height: 1.15; overflow-wrap: break-word; }
        .next-line { display: flex; align-items: center; font-size: 1.15rem; font-weight: 500; margin-top: 0.45rem; overflow-wrap: break-word; }
        .next-line .icon { margin-right: 0.8rem; color: #6b7280; }
        .next-line span { min-width: 0; }
        .next-line--time { font-size: 1.35rem; font-weight: 700; }
        .next .badge { margin-top: 0.5rem; }

        .countdown {
            background: var(--accent-soft);
            border-top: 1px solid var(--line-soft);
            border-left: 0.35rem solid var(--accent);
            color: var(--accent-dark);
            font-size: 1.15rem;
            font-weight: 700;
            padding: 0.7rem 1rem;
        }

        .empty { padding: 2.5rem 1.25rem; font-size: 1.2rem; font-weight: 500; text-align: center; color: var(--muted); background: #fff; }

        .badge {
            display: inline-flex;
            align-items: center;
            border: 1px solid;
            border-radius: 0.25rem;
            font-weight: 700;
            font-size: 0.95rem;
            padding: 0.2rem 0.7rem;
            white-space: nowrap;
        }

        .badge .icon { width: 1.15em; height: 1.15em; margin-right: 0.45rem; }
        .badge--running { background: #15803d; border-color: #15803d; color: #fff; }
        .badge--approved { background: #dcfce7; border-color: #86efac; color: #166534; }
        .badge--pending { background: #fef9c3; border-color: #facc15; color: #854d0e; }
        .badge-dot { width: 0.7em; height: 0.7em; margin-right: 0.55em; border-radius: 50%; background: #fff; animation: pulse 2s ease-in-out infinite; }

        @keyframes pulse {
            50% { opacity: 0.3; }
        }

        @media (prefers-reduced-motion: reduce) {
            .badge-dot { animation: none; }
        }

        table { width: 100%; border-collapse: collapse; background: #fff; }
        th { background: #f9fafb; border-bottom: 1px solid var(--line-soft); color: var(--muted); font-size: 1rem; font-weight: 700; text-align: left; padding: 0.5rem 1rem; }
        td { font-size: 1.1rem; font-weight: 500; padding: 0.6rem 1rem; border-top: 1px solid var(--desktop); overflow-wrap: break-word; }
        .cell-order { color: #6b7280; font-variant-numeric: tabular-nums; }
        .cell-order .icon { display: block; width: 1.1em; height: 1.1em; fill: currentColor; color: var(--accent-dark); }
        .cell-room, .cell-time { font-weight: 700; }
        tbody tr:nth-child(even) td { background: #f9fafb; }
        tbody tr.is-next td { background: var(--accent-soft); }

        .footer {
            background: var(--window);
            border-top: 1px solid var(--line);
            color: var(--muted);
            display: flex;
            align-items: center;
            padding: 0.7rem 1.25rem;
            font-size: 1rem;
            font-weight: 500;
        }

        .footer .icon { margin-right: 0.8rem; color: var(--accent-dark); }
        .footer-motto { margin-left: auto; padding-left: 1.5rem; font-weight: 700; color: var(--ink); white-space: nowrap; }

        /* Phones: every schedule is listed as a card, without auto-scroll. */
        @media (max-width: 899px) {
            .schedule-panel .panel-title { flex-wrap: wrap; }
            .schedule-panel .chip { display: none; }
            .schedule-panel .request-link { margin: 0.6rem 0 0; width: 100%; text-align: center; padding: 0.7rem 1rem; }
            .seek { flex: 1 1 calc(100% - 9rem); }
            .transport button, .transport-count, .transport-left { order: 1; margin-top: 0.6rem; }
            .transport-left { margin-left: auto; }
            thead { display: none; }
            table, tbody, tr, td { display: block; }
            tbody tr { padding: 0.8rem 1rem; border-top: 1px solid var(--line-soft); border-left: 0.3rem solid transparent; }
            tbody tr.is-next { background: var(--accent-soft); border-left-color: var(--accent); }
            td, tbody tr:nth-child(even) td, tbody tr.is-next td { border: 0; padding: 0.15rem 0; background: none; }
            td[data-label]::before { content: attr(data-label) ': '; color: var(--muted); font-weight: 400; }
            td.cell-day, td.cell-order { display: none; }
            .footer-motto { display: none; }
        }

        /* TVs and desktops: one fixed screen, scaled to the viewport. */
        @media (min-width: 900px) {
            html { font-size: 0.8333vw; }
            body { height: 100vh; overflow: hidden; }
            .header { display: flex; align-items: center; height: 6.6rem; flex-shrink: 0; padding: 0 1.75rem; }
            .brand { flex: 1; padding: 0; }
            .brand img { height: 4.6rem; max-width: 12rem; margin-right: 1.25rem; }
            .brand-name { font-size: 1.9rem; white-space: nowrap; }
            .brand-motto { font-size: 1.2rem; white-space: nowrap; }
            .header-title { font-size: 1.8rem; padding: 0 1.5rem; text-align: center; }
            .header-clock { flex: 1; align-items: center; justify-content: flex-end; padding: 0; }
            #board-date { font-size: 1.6rem; margin-right: 1.5rem; }
            #board-time { font-size: 3.2rem; background: #fff; border: 1px solid var(--line); border-radius: 0.4rem; box-shadow: inset 0 2px 4px rgba(31, 41, 55, 0.12); padding: 0.35rem 1.2rem; }

            #board { flex: 1 1 0; min-height: 0; padding: 1.4rem 1.75rem 0; }
            .panel { border-radius: 0.5rem; margin-bottom: 1.4rem; }
            .panel-title { font-size: 1.5rem; padding: 0 1.5rem; height: 3.9rem; flex-shrink: 0; }
            .panels { display: flex; flex: 1 1 0; min-height: 0; margin-bottom: 1.4rem; }
            .panels .panel { width: 42%; margin: 0; display: flex; flex-direction: column; }
            .panels .panel:first-child { width: 58%; margin-right: 1.4rem; }
            .request-link { font-size: 1.4rem; padding: 0.5rem 1.5rem; }
            .chip { padding: 0.25rem 0.9rem; }

            .slot { flex: 1; min-height: 0; }
            .screen { flex: 1; min-height: 0; padding: 1.6rem 2rem; }
            .screen .badge { top: 1.6rem; left: 2rem; font-size: 1.5rem; padding: 0.35rem 1.1rem; }
            .screen-door { font-size: 11rem; }
            .screen-room { font-size: 4.4rem; }
            .screen-title { font-size: 2.3rem; margin-top: 0.5rem; }
            .screen-organizer { font-size: 1.8rem; margin-top: 0.3rem; }
            .screen--idle img { height: 9rem; margin-bottom: 1.75rem; }
            .screen--idle p { font-size: 2rem; }
            .transport { flex-shrink: 0; flex-wrap: nowrap; height: 4.2rem; padding: 0 1.5rem; font-size: 1.7rem; }
            .transport button { font-size: 1.4rem; padding: 0.45rem 0.9rem; margin-right: 0.5rem; }
            .transport-count { margin: 0 2rem 0 0.75rem; }
            .transport-left { margin-left: 2rem; }
            .seek { height: 0.8rem; border-radius: 0.4rem; margin: 0 1.5rem; }
            .seek-fill { border-radius: 0.4rem; }
            .seek-fill::after { width: 1.7rem; height: 1.7rem; margin-top: -0.85rem; right: -0.85rem; }

            .next { flex: 1; min-height: 0; padding: 1.5rem; overflow: hidden; }
            .next-photo { width: 30%; margin-right: 1.75rem; height: 100%; }
            .next-photo--empty { font-size: 5rem; }
            .next-body { display: flex; flex-direction: column; align-items: flex-start; justify-content: center; }
            .next-room { font-size: 2.7rem; }
            .next .badge { font-size: 1.4rem; margin-top: 0.7rem; }
            .next-line { font-size: 1.75rem; margin-top: 0.6rem; max-width: 100%; }
            .next-line--time { font-size: 2.2rem; }
            .next-line .icon { width: 1.25em; height: 1.25em; margin-right: 1rem; }
            .countdown { flex-shrink: 0; height: 4.2rem; display: flex; align-items: center; font-size: 1.7rem; padding: 0 1.5rem; border-left-width: 0.5rem; }
            .empty { flex: 1; display: flex; align-items: center; justify-content: center; font-size: 1.9rem; }

            .screen-room, .screen-title, .screen-organizer, .next-room, .next-line span, td {
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
                max-width: 100%;
            }

            /* Room for five rows, so the layout does not jump when there are fewer. */
            .schedule-panel { flex-shrink: 0; height: 23.2rem; display: flex; flex-direction: column; }
            /* The header stays put while the body, five rows high, scrolls. */
            table, thead, tbody { display: block; }
            table { flex: 1; }
            tr { display: table; width: 100%; table-layout: fixed; }
            tbody { height: 16rem; overflow-y: auto; scrollbar-width: none; }
            tbody::-webkit-scrollbar { display: none; }
            th:nth-child(1), td:nth-child(1) { width: 5%; }
            th:nth-child(2), td:nth-child(2) { width: 12%; }
            th:nth-child(3), td:nth-child(3) { width: 8%; }
            th:nth-child(4), td:nth-child(4) { width: 17%; }
            th:nth-child(5), td:nth-child(5) { width: 13%; }
            th:nth-child(6), td:nth-child(6) { width: 16%; }
            th:nth-child(7), td:nth-child(7) { width: 17%; }
            th:nth-child(8), td:nth-child(8) { width: 12%; }
            th { font-size: 1.4rem; padding: 0 1.25rem; height: 3rem; }
            td { font-size: 1.6rem; padding: 0 1.25rem; height: 3.2rem; }
            td:first-child, th:first-child { padding: 0 0 0 1.5rem; }
            td:last-child { padding-right: 0; text-overflow: clip; }
            tbody tr.is-next td:first-child { box-shadow: inset 0.5rem 0 0 var(--accent); }
            td .badge { font-size: 1.35rem; padding: 0.2rem 0.9rem; }
            .footer { flex-shrink: 0; font-size: 1.5rem; padding: 0 1.75rem; height: 3.6rem; }
        }

        /* Wider than 16:9: scale by height instead so nothing is cut off. */
        @media (min-width: 900px) and (min-aspect-ratio: 16/9) {
            html { font-size: 1.4815vh; }
        }
    </style>
</head>

<body>
    <svg style="display: none" aria-hidden="true">
        <symbol id="i-play" viewBox="0 0 24 24"><path d="M7 4v16l13-8z" /></symbol>
        <symbol id="i-previous" viewBox="0 0 24 24"><path d="M6 5v14M19 5v14l-10-7z" /></symbol>
        <symbol id="i-following" viewBox="0 0 24 24"><path d="M18 5v14M5 5v14l10-7z" /></symbol>
        <symbol id="i-people" viewBox="0 0 24 24"><path d="M17 20v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2M10 10a4 4 0 1 0 0-8 4 4 0 0 0 0 8M21 20v-2a4 4 0 0 0-3-3.87M16 2.13a4 4 0 0 1 0 7.75" /></symbol>
        <symbol id="i-clock" viewBox="0 0 24 24"><path d="M12 7v5l3 2M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z" /></symbol>
        <symbol id="i-note" viewBox="0 0 24 24"><path d="M9 7h6M9 11h6M9 15h3M6 3h12a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1z" /></symbol>
        <symbol id="i-calendar" viewBox="0 0 24 24"><path d="M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z" /></symbol>
        <symbol id="i-check" viewBox="0 0 24 24"><path d="M8 12l3 3 5-6M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z" /></symbol>
        <symbol id="i-hourglass" viewBox="0 0 24 24"><path d="M6 2h12M6 22h12M7 2v4l5 6 5-6V2M7 22v-4l5-6 5 6v4" /></symbol>
        <symbol id="i-next" viewBox="0 0 24 24"><path d="M5 5l7 7-7 7M12 5l7 7-7 7" /></symbol>
        <symbol id="i-megaphone" viewBox="0 0 24 24"><path d="M3 10v4h4l9 5V5l-9 5zM7 14l1.5 6H11M19.5 9a4 4 0 0 1 0 6" /></symbol>
        <symbol id="i-door" viewBox="0 0 24 24"><path d="M3 21h18M6 21V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v17M14 12v.01" /></symbol>
    </svg>

    <header class="header">
        <div class="brand">
            <img src="{{ $logoUrl }}" alt="">
            <div>
                <div class="brand-name">RSUD Kabupaten Temanggung</div>
                <div class="brand-motto">Kesembuhan dan kepuasan pasien merupakan kebahagiaan kami</div>
            </div>
        </div>
        <h1 class="header-title">Sistem Antrian Penggunaan Ruang Rapat</h1>
        <div class="header-clock">
            <div id="board-date">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</div>
            <div id="board-time">{{ now()->format('H:i:s') }}</div>
        </div>
    </header>

    <main id="board">
        <div class="panels">
            <section class="panel">
                <h2 class="panel-title"><svg class="icon"><use xlink:href="#i-people" /></svg> Sedang digunakan</h2>
                @forelse ($running as $schedule)
                    @include('schedule.partials.running')
                @empty
                    <div class="screen screen--idle">
                        <img src="{{ $logoUrl }}" alt="">
                        <p>Tidak ada ruang yang sedang digunakan.</p>
                    </div>
                    <div class="transport transport--idle" aria-hidden="true">--.-- <div class="seek"></div> --.--</div>
                @endforelse
            </section>

            <section class="panel">
                <h2 class="panel-title"><svg class="icon"><use xlink:href="#i-next" /></svg> Antrian berikutnya</h2>
                @forelse ($next as $schedule)
                    @include('schedule.partials.next')
                @empty
                    <p class="empty">Belum ada antrian berikutnya.</p>
                @endforelse
            </section>
        </div>

        <section class="panel schedule-panel">
            <h2 class="panel-title">
                <svg class="icon"><use xlink:href="#i-calendar" /></svg> Jadwal selanjutnya
                @if ($upcoming->isNotEmpty())
                    <span class="chip">{{ $upcoming->count() }} jadwal terdekat</span>
                @endif
                <a class="request-link" href="{{ route('schedule.requests.create') }}">Ajukan jadwal</a>
            </h2>
            @if ($upcoming->isEmpty())
                <p class="empty">Belum ada jadwal penggunaan ruang rapat.</p>
            @else
                <table>
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Tanggal</th>
                            <th>Hari</th>
                            <th>Ruang</th>
                            <th>Waktu</th>
                            <th>Pengguna</th>
                            <th>Keperluan</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody id="schedule-rows">
                        @foreach ($upcoming as $schedule)
                            <tr @class(['is-next' => $loop->first])>
                                <td class="cell-order">
                                    @if ($loop->first)
                                        <svg class="icon" role="img" aria-label="1, antrian berikutnya"><use xlink:href="#i-play" /></svg>
                                    @else
                                        {{ $loop->iteration }}
                                    @endif
                                </td>
                                <td data-label="Tanggal">{{ $schedule->starts_at->locale('id')->translatedFormat('d M Y') }}</td>
                                <td class="cell-day">{{ $schedule->starts_at->locale('id')->translatedFormat('l') }}</td>
                                <td class="cell-room" data-label="Ruang">{{ $schedule->roomNames() }}</td>
                                <td class="cell-time" data-label="Waktu">{{ $schedule->timeRange() }}</td>
                                <td data-label="Pengguna">{{ $schedule->organizer ?: '-' }}</td>
                                <td data-label="Keperluan">{{ $schedule->title }}</td>
                                <td>@include('schedule.partials.badge')</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    </main>

    <footer class="footer">
        <svg class="icon"><use xlink:href="#i-megaphone" /></svg>
        <span>Silakan cek jadwal sebelum mengajukan peminjaman ruang rapat, untuk menghindari bentrok jadwal.</span>
        <span class="footer-motto">Melayani dengan Hati</span>
    </footer>

    <script>
        (function() {
            var ROTATE_INTERVAL = 8000;
            var REFRESH_INTERVAL = 30000;
            var SCROLL_PAUSE = 4000;
            var SCROLL_ROW_DURATION = 2500;
            var DAYS = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            var MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September',
                'Oktober', 'November', 'Desember'
            ];

            // The clock follows the server, because Smart TV clocks are often wrong.
            var UTC_OFFSET = {{ now()->utcOffset() * 60000 }};
            var serverOffset = {{ now()->timestamp * 1000 }} - Date.now();

            function pad(number) {
                return (number < 10 ? '0' : '') + number;
            }

            function duration(milliseconds) {
                var minutes = Math.ceil(milliseconds / 60000);
                var days = Math.floor(minutes / 1440);
                var hours = Math.floor(minutes % 1440 / 60);
                var parts = [];
                if (days) {
                    parts.push(days + ' hari');
                }
                if (hours) {
                    parts.push(hours + ' jam');
                }
                if (minutes % 60 && !days) {
                    parts.push(minutes % 60 + ' menit');
                }
                return parts.join(' ');
            }

            function showProgress(now) {
                var slots = board.querySelectorAll('[data-rotate="running"]');
                for (var i = 0; i < slots.length; i++) {
                    var start = slots[i].getAttribute('data-start') * 1000;
                    var end = slots[i].getAttribute('data-end') * 1000;
                    slots[i].querySelector('.seek-fill').style.width = Math.max(0, Math.min(100, (now - start) / (end - start) * 100)) + '%';
                    slots[i].querySelector('.transport-left').textContent = end > now ? 'Sisa ' + duration(end - now) : 'Selesai';
                }

                var countdown = board.querySelector('.countdown');
                if (countdown) {
                    var wait = countdown.getAttribute('data-start') * 1000 - now;
                    countdown.textContent = wait > 0 ? 'Mulai dalam ' + duration(wait) : 'Segera dimulai';
                }
            }

            function tick() {
                var now = new Date(Date.now() + serverOffset + UTC_OFFSET);
                document.getElementById('board-date').textContent = DAYS[now.getUTCDay()] + ', ' + now.getUTCDate() + ' ' +
                    MONTHS[now.getUTCMonth()] + ' ' + now.getUTCFullYear();
                document.getElementById('board-time').textContent = pad(now.getUTCHours()) + ':' + pad(now.getUTCMinutes()) +
                    ':' + pad(now.getUTCSeconds());
                showProgress(Date.now() + serverOffset);
            }

            var board = document.getElementById('board');
            var currentHtml = board.innerHTML;
            var step = 0;
            var rotation = null;

            function showStep() {
                var items = board.querySelectorAll('[data-rotate="running"]');
                for (var i = 0; i < items.length; i++) {
                    items[i].classList.toggle('is-active', i === step % items.length);
                }
            }

            // Scroll the schedule from top to bottom, pause, then start again from the top.
            var scrollPosition = 0;
            var scrollPausedUntil = Date.now() + SCROLL_PAUSE;
            var lastFrame = Date.now();

            function pauseScroll() {
                scrollPausedUntil = Date.now() + SCROLL_PAUSE;
            }

            function scrollRows() {
                var now = Date.now();
                var elapsed = Math.min(now - lastFrame, 100);
                var rows = document.getElementById('schedule-rows');
                var distance = rows ? rows.scrollHeight - rows.clientHeight : 0;
                lastFrame = now;

                // Five rows fit exactly, so ignore a few pixels of rounding.
                if (distance > 5) {
                    if (now < scrollPausedUntil) {
                        scrollPosition = rows.scrollTop;
                    } else if (scrollPosition >= distance - 1) {
                        rows.scrollTop = 0;
                        pauseScroll();
                    } else {
                        scrollPosition = Math.min(scrollPosition + rows.rows[0].offsetHeight * elapsed / SCROLL_ROW_DURATION, distance);
                        rows.scrollTop = scrollPosition;
                        if (scrollPosition >= distance) {
                            pauseScroll();
                        }
                    }
                }

                window.requestAnimationFrame(scrollRows);
            }

            function refresh() {
                fetch(window.location.href, {
                    cache: 'no-store'
                }).then(function(response) {
                    return response.ok ? response.text() : null;
                }).then(function(html) {
                    var fresh = html && new DOMParser().parseFromString(html, 'text/html').getElementById('board');
                    if (fresh && fresh.innerHTML !== currentHtml) {
                        currentHtml = fresh.innerHTML;
                        board.innerHTML = currentHtml;
                        showStep();
                        tick();

                        var rows = document.getElementById('schedule-rows');
                        if (rows) {
                            rows.scrollTop = scrollPosition;
                        }
                    }
                }).catch(function() {
                    // Keep showing the last known schedule while the network is down.
                });
            }

            function restartRotation() {
                clearInterval(rotation);
                rotation = setInterval(function() {
                    step++;
                    showStep();
                }, ROTATE_INTERVAL);
            }

            // The previous and next buttons switch between the rooms in use.
            board.addEventListener('click', function(event) {
                var target = event.target;
                while (target && target !== board && !target.hasAttribute('data-move')) {
                    target = target.parentNode;
                }
                if (!target || target === board) {
                    return;
                }

                var move = target.getAttribute('data-move');
                var count = board.querySelectorAll('[data-rotate="running"]').length;
                step = (step + Number(move) + count) % count;
                showStep();
                board.querySelector('.is-active [data-move="' + move + '"]').focus();
                restartRotation();
            });

            // Someone scrolling by hand takes over for a moment.
            board.addEventListener('wheel', pauseScroll);
            board.addEventListener('touchmove', pauseScroll);

            tick();
            setInterval(tick, 1000);
            scrollRows();
            restartRotation();
            setInterval(refresh, REFRESH_INTERVAL);
        }());
    </script>
</body>

</html>
