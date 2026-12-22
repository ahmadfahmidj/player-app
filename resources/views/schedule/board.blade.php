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
        * { margin: 0; padding: 0; box-sizing: border-box; }

        html { font-size: 14px; }

        body {
            font-family: 'Outfit', 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: #0b2a5b;
            background: #e6f1fc;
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

        .header { background: #fff; border-bottom: 3px solid #1565c0; }
        .brand { display: flex; align-items: center; padding: 1rem 1.25rem; }
        .brand img { height: 4rem; width: auto; max-width: 9rem; object-fit: contain; margin-right: 1rem; }
        .brand-name { font-size: 1.35rem; font-weight: 800; text-transform: uppercase; line-height: 1.15; }
        .brand-motto { font-size: 1rem; font-weight: 600; font-style: italic; color: #1565c0; margin-top: 0.25rem; }

        .header-title {
            background: #0b3d8c;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0.9rem 1.25rem;
            font-size: 1.25rem;
            font-weight: 700;
            line-height: 1.25;
        }

        .header-title .icon { font-size: 1.8rem; margin-right: 1rem; }
        .header-clock { text-align: center; padding: 0.75rem 1.25rem; }
        #board-date { font-size: 1.1rem; font-weight: 600; }
        #board-time { font-size: 2.2rem; font-weight: 800; line-height: 1.1; font-variant-numeric: tabular-nums; }

        #board { flex: 1 0 auto; display: flex; flex-direction: column; padding: 1rem; }
        .panel { background: #fff; border: 2px solid #1565c0; border-radius: 1rem; overflow: hidden; margin-bottom: 1rem; }

        .panel-title {
            background: #0b3d8c;
            color: #fff;
            font-size: 1.35rem;
            font-weight: 700;
            padding: 0.65rem 1.25rem;
            display: flex;
            align-items: center;
        }

        .panel-title .icon { margin-right: 0.9rem; }

        .request-link {
            margin-left: auto;
            background: #fff;
            color: #0b3d8c;
            font-size: 1rem;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
            border-radius: 2rem;
            padding: 0.4rem 1.1rem;
        }

        .request-link:hover, .request-link:focus { background: #d6e8fb; }

        .slot { display: none; padding: 1.1rem; }
        .slot.is-active { display: flex; }
        .slot-photo { width: 38%; border-radius: 0.75rem; object-fit: cover; margin-right: 1.25rem; background: #cfe2f7; }

        .slot-photo--empty {
            display: flex;
            align-items: center;
            justify-content: center;
            color: #1565c0;
            font-size: 3rem;
            min-height: 9rem;
        }

        .slot-body { flex: 1; min-width: 0; }
        .slot-room { font-size: 1.7rem; font-weight: 800; line-height: 1.15; }
        .slot-line { display: flex; align-items: center; font-size: 1.2rem; font-weight: 500; margin-top: 0.45rem; overflow-wrap: break-word; }
        .slot-line .icon { margin-right: 0.8rem; color: #0b3d8c; }
        .slot-line span { min-width: 0; }
        .slot-line--time { font-size: 1.45rem; font-weight: 700; }
        .slot-empty { padding: 2.5rem 1.25rem; font-size: 1.25rem; font-weight: 500; text-align: center; color: #44618c; margin: auto; }

        .badge {
            display: inline-flex;
            align-items: center;
            border-radius: 2rem;
            color: #fff;
            font-weight: 700;
            font-size: 1rem;
            padding: 0.3rem 0.95rem;
            white-space: nowrap;
        }

        .badge .icon { width: 1.15em; height: 1.15em; margin-right: 0.45rem; }
        .badge--running, .badge--approved { background: #1b7f2a; }
        .badge--pending { background: #1976d2; }
        .slot-head .badge { margin-top: 0.5rem; }

        table { width: 100%; border-collapse: collapse; }
        th { background: #1565c0; color: #fff; font-size: 1.05rem; font-weight: 600; text-align: left; padding: 0.5rem 1rem; }
        td { font-size: 1.1rem; font-weight: 500; padding: 0.6rem 1rem; border-top: 1px solid #c4d9f0; overflow-wrap: break-word; }
        tbody tr:nth-child(even) td { background: #f1f7fe; }

        .footer {
            background: #0b3d8c;
            color: #fff;
            display: flex;
            align-items: center;
            padding: 0.8rem 1.5rem;
            font-size: 1.1rem;
            font-weight: 500;
        }

        .footer .icon { margin-right: 1rem; }
        .footer-motto { margin-left: auto; padding-left: 1.5rem; font-style: italic; font-weight: 600; white-space: nowrap; }

        /* Phones: every schedule is listed as a card, without auto-scroll. */
        @media (max-width: 899px) {
            thead { display: none; }
            table, tbody, tr, td { display: block; }
            tbody tr { padding: 0.8rem 1.1rem; border-top: 1px solid #c4d9f0; }
            td, tbody tr:nth-child(even) td { border: 0; padding: 0.15rem 0; background: none; }
            td[data-label]::before { content: attr(data-label) ': '; color: #44618c; font-weight: 400; }
            td.cell-day { display: none; }
            .footer-motto { display: none; }
            .panel-title { font-size: 1.15rem; }
        }

        /* TVs and desktops: one fixed screen, scaled to the viewport. */
        @media (min-width: 900px) {
            html { font-size: 0.8333vw; }
            body { height: 100vh; overflow: hidden; }
            .header { display: flex; align-items: stretch; height: 7.5rem; flex-shrink: 0; }
            .brand { flex: 1; padding: 0 2rem; }
            .brand img { height: 5.5rem; max-width: 12rem; margin-right: 1.5rem; }
            .brand-name { font-size: 1.8rem; white-space: nowrap; }
            .brand-motto { font-size: 1.2rem; line-height: 1.25; }
            .header-title { font-size: 2rem; padding: 0 3.5rem; border-radius: 0 0 3rem 3rem; }
            .header-title .icon { font-size: 3rem; margin-right: 1.5rem; }
            .header-clock { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; }
            #board-date { font-size: 1.7rem; }
            #board-time { font-size: 3.8rem; }

            #board { flex: 1 1 0; min-height: 0; padding: 1.5rem 1.5rem 0; }
            .panels { display: flex; flex: 1 1 0; min-height: 0; margin-bottom: 1.5rem; }
            .panels .panel { width: 50%; margin: 0 0.75rem 0 0; display: flex; flex-direction: column; }
            .panels .panel + .panel { margin: 0 0 0 0.75rem; }
            .panel { border-width: 3px; border-radius: 1.5rem; margin-bottom: 1.5rem; }
            .panel-title { font-size: 2.1rem; padding: 0.8rem 2rem; flex-shrink: 0; }
            .request-link { font-size: 1.4rem; padding: 0.4rem 1.6rem; }

            .slot { padding: 1.5rem; flex: 1; min-height: 0; overflow: hidden; }
            .slot-photo { width: 28%; margin-right: 2rem; border-radius: 1rem; height: 100%; }
            .slot-photo--empty { font-size: 6rem; }
            .slot-body { display: flex; flex-direction: column; justify-content: center; }
            .slot-head { display: flex; align-items: center; justify-content: space-between; }
            .slot-head .badge { font-size: 1.2rem; padding: 0.4rem 1.1rem; margin: 0 0 0 1rem; flex-shrink: 0; }
            .slot-room { font-size: 2.4rem; min-width: 0; }
            .slot-line { font-size: 1.8rem; margin-top: 0.5rem; }
            .slot-line--time { font-size: 2.2rem; }
            .slot-line span, td {
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
            .slot-line .icon { width: 1.25em; height: 1.25em; margin-right: 1.2rem; }
            .slot-empty { font-size: 2rem; }

            /* Room for five rows, so the layout does not jump when there are fewer. */
            .schedule-panel { flex-shrink: 0; height: 24.8rem; }
            /* The header stays put while the body, five rows high, scrolls. */
            table, thead, tbody { display: block; }
            tr { display: table; width: 100%; table-layout: fixed; }
            tbody { height: 16rem; overflow-y: auto; scrollbar-width: none; }
            tbody::-webkit-scrollbar { display: none; }
            th:nth-child(1), td:nth-child(1) { width: 13%; }
            th:nth-child(2), td:nth-child(2) { width: 8%; }
            th:nth-child(3), td:nth-child(3) { width: 18%; }
            th:nth-child(4), td:nth-child(4) { width: 13%; }
            th:nth-child(5), td:nth-child(5) { width: 16%; }
            th:nth-child(6), td:nth-child(6) { width: 19%; }
            th:nth-child(7), td:nth-child(7) { width: 13%; }
            th { font-size: 1.5rem; padding: 0.6rem 1.25rem; }
            td { font-size: 1.55rem; padding: 0 1.25rem; height: 3.2rem; }
            td .badge { font-size: 1.3rem; padding: 0.25rem 1.2rem; }
            .schedule-panel .slot-empty { height: 19rem; display: flex; align-items: center; justify-content: center; }
            .footer { flex-shrink: 0; font-size: 1.6rem; padding: 1.1rem 2.5rem; }
        }

        /* Wider than 16:9: scale by height instead so nothing is cut off. */
        @media (min-width: 900px) and (min-aspect-ratio: 16/9) {
            html { font-size: 1.4815vh; }
        }
    </style>
</head>

<body>
    <svg style="display: none" aria-hidden="true">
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
        <h1 class="header-title">
            <svg class="icon"><use xlink:href="#i-people" /></svg>
            <span>Sistem Antrian<br>Penggunaan Ruang Rapat</span>
        </h1>
        <div class="header-clock">
            <div id="board-date">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</div>
            <div id="board-time">{{ now()->format('H:i:s') }}</div>
        </div>
    </header>

    <main id="board">
        <div class="panels">
            <section class="panel">
                <h2 class="panel-title"><svg class="icon"><use xlink:href="#i-people" /></svg> Sedang Digunakan</h2>
                @forelse ($running as $schedule)
                    @include('schedule.partials.slot', ['group' => 'running', 'isRunning' => true])
                @empty
                    <p class="slot-empty">Tidak ada ruang yang sedang digunakan.</p>
                @endforelse
            </section>

            <section class="panel">
                <h2 class="panel-title"><svg class="icon"><use xlink:href="#i-next" /></svg> Antrian Berikutnya</h2>
                @forelse ($next as $schedule)
                    @include('schedule.partials.slot', ['group' => 'next', 'isRunning' => false])
                @empty
                    <p class="slot-empty">Belum ada antrian berikutnya.</p>
                @endforelse
            </section>
        </div>

        <section class="panel schedule-panel">
            <h2 class="panel-title">
                <svg class="icon"><use xlink:href="#i-calendar" /></svg> Jadwal Penggunaan Ruang Rapat Selanjutnya
                <a class="request-link" href="{{ route('schedule.requests.create') }}">Ajukan Jadwal</a>
            </h2>
            @if ($upcoming->isEmpty())
                <p class="slot-empty">Belum ada jadwal penggunaan ruang rapat.</p>
            @else
                <table>
                    <thead>
                        <tr>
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
                            <tr>
                                <td data-label="Tanggal">{{ $schedule->starts_at->locale('id')->translatedFormat('d M Y') }}</td>
                                <td class="cell-day">{{ $schedule->starts_at->locale('id')->translatedFormat('l') }}</td>
                                <td data-label="Ruang">{{ $schedule->roomNames() }}</td>
                                <td data-label="Waktu">{{ $schedule->timeRange() }}</td>
                                <td data-label="Pengguna">{{ $schedule->organizer ?: '-' }}</td>
                                <td data-label="Keperluan">{{ $schedule->title }}</td>
                                <td>@include('schedule.partials.badge', ['isRunning' => false])</td>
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
            var serverOffset = {{ (now()->timestamp + now()->utcOffset() * 60) * 1000 }} - Date.now();

            function pad(number) {
                return (number < 10 ? '0' : '') + number;
            }

            function tick() {
                var now = new Date(Date.now() + serverOffset);
                document.getElementById('board-date').textContent = DAYS[now.getUTCDay()] + ', ' + now.getUTCDate() + ' ' +
                    MONTHS[now.getUTCMonth()] + ' ' + now.getUTCFullYear();
                document.getElementById('board-time').textContent = pad(now.getUTCHours()) + ':' + pad(now.getUTCMinutes()) +
                    ':' + pad(now.getUTCSeconds());
            }

            var board = document.getElementById('board');
            var currentHtml = board.innerHTML;
            var step = 0;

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

                        var rows = document.getElementById('schedule-rows');
                        if (rows) {
                            rows.scrollTop = scrollPosition;
                        }
                    }
                }).catch(function() {
                    // Keep showing the last known schedule while the network is down.
                });
            }

            // Someone scrolling by hand takes over for a moment.
            board.addEventListener('wheel', pauseScroll);
            board.addEventListener('touchmove', pauseScroll);

            tick();
            setInterval(tick, 1000);
            scrollRows();
            setInterval(function() {
                step++;
                showStep();
            }, ROTATE_INTERVAL);
            setInterval(refresh, REFRESH_INTERVAL);
        }());
    </script>
</body>

</html>
