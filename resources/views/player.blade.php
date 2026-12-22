<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
        content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, minimum-scale=1.0">
    <title>Hospital TV</title>
    @vite(['resources/css/app.css', 'resources/js/player.js'])
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html,
        body {
            width: 100%;
            height: 100%;
            overflow: hidden;
            background: #050505;
            font-family: 'Outfit', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
        }

        #video-container {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
        }

        #logo {
            position: absolute;
            top: 2rem;
            left: 2rem;
            max-height: 80px;
            max-width: 220px;
            object-fit: contain;
            z-index: 40;
            transition: opacity 0.5s ease-in-out;
        }

        #my-video {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
        }

        .video-js {
            width: 100% !important;
            height: 100% !important;
            background-color: transparent !important;
        }

        .vjs-tech {
            object-fit: fill !important;
            width: 100% !important;
            height: 100% !important;
        }

        .video-js .vjs-big-play-button {
            display: none !important;
        }

        #video-transition {
            position: absolute;
            inset: 0;
            z-index: 14;
            display: none;
            align-items: center;
            justify-content: center;
            background: #050505;
        }

        #video-transition.is-visible {
            display: flex;
        }

        #video-transition img {
            width: min(28vw, 180px);
            height: min(28vw, 180px);
            object-fit: contain;
        }

        /* Ticker - TV-optimized (no backdrop-filter) */
        #ticker-glass {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            padding: 1.25rem 0;
            z-index: 30;
            background: rgba(2, 6, 23, 0.85);
            border-top: 2px solid rgba(56, 189, 248, 0.6);
            overflow: hidden;
            display: flex;
            align-items: center;
        }

        #ticker-badge {
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0 2.5rem 0 2rem;
            background: linear-gradient(90deg, #0f172a, #1e3a8a);
            color: #f8fafc;
            font-weight: 700;
            font-size: 1.15rem;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            z-index: 35;
            min-width: 150px;
            border-right: 4px solid #38bdf8;
            border-top-right-radius: 1.5rem;
            border-bottom-right-radius: 1.5rem;
            box-shadow: 6px 0 20px rgba(0, 0, 0, 0.5);
        }

        #ticker-badge svg {
            width: 1.5rem;
            height: 1.5rem;
            margin-right: 0.75rem;
            color: #38bdf8;
            flex-shrink: 0;
        }

        #ticker-bar {
            flex-grow: 1;
            overflow: hidden;
            white-space: nowrap;
            position: relative;
        }

        #ticker-text {
            display: inline-block;
            padding-left: 100vw;
            animation: marquee 25s linear infinite;
            font-size: 1.5rem;
            font-weight: 600;
            color: #f8fafc;
            letter-spacing: 0.05em;
        }

        @keyframes marquee {
            0% {
                transform: translateX(0);
            }

            100% {
                transform: translateX(-100%);
            }
        }

        /* Portrait Adjustments for Ticker */
        body.is-portrait #ticker-glass {
            padding: 0.65rem 0;
            border-top-width: 1px;
        }

        body.is-portrait #ticker-badge {
            padding: 0 1.25rem 0 1rem;
            font-size: 0.85rem;
            min-width: 120px;
            border-right-width: 2px;
            border-top-right-radius: 1rem;
            border-bottom-right-radius: 1rem;
            box-shadow: 4px 0 10px rgba(0, 0, 0, 0.4);
        }

        body.is-portrait #ticker-badge svg {
            width: 1.1rem;
            height: 1.1rem;
            margin-right: 0.4rem;
        }

        body.is-portrait #ticker-text {
            font-size: 1rem;
            letter-spacing: 0.03em;
        }

        /* Event Overlay - TV-optimized (no backdrop-filter) */
        #overlay-stage {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 25;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        #event-overlay {
            background: rgba(2, 6, 23, 0.92);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-top: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 2rem;
            padding: 3rem 4rem;
            width: 80%;
            max-width: 1200px;
            color: white;
            text-align: center;
            display: none;
            box-sizing: border-box;
        }

        .overlay-location {
            font-size: 3.5rem;
            font-weight: 900;
            color: #fce7f3;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            margin-bottom: 2rem;
        }

        .overlay-main-box {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 1.5rem;
            padding: 3rem 2rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-top: 1px solid rgba(255, 255, 255, 0.2);
        }

        .overlay-subtitle {
            font-size: 1.5rem;
            font-weight: 700;
            color: #fbbf24;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            margin-bottom: 1rem;
        }

        .overlay-title {
            font-size: 4rem;
            font-weight: 900;
            line-height: 1.1;
            text-transform: uppercase;
            margin-bottom: 3rem;
        }

        .overlay-details-grid {
            display: flex;
            justify-content: space-between;
        }

        .overlay-detail-card {
            background: rgba(0, 0, 0, 0.3);
            border-radius: 1rem;
            padding: 1.5rem;
            display: flex;
            align-items: center;
            text-align: left;
            border: 1px solid rgba(255, 255, 255, 0.1);
            width: 48%;
            /* Compat sizing */
        }

        .overlay-icon {
            color: #fbbf24;
            width: 3rem;
            height: 3rem;
            flex-shrink: 0;
            margin-right: 1.5rem;
        }

        .overlay-detail-content {
            flex-grow: 1;
        }

        .overlay-detail-label {
            font-size: 0.9rem;
            color: #94A3B8;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 0.25rem;
        }

        .overlay-detail-value {
            font-size: 1.5rem;
            font-weight: 700;
        }

        /* The room's next event, beside the main overlay */
        #next-event {
            display: none;
            width: 24%;
            margin-left: 2%;
            box-sizing: border-box;
            background: rgba(2, 6, 23, 0.92);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-top: 4px solid #38bdf8;
            border-radius: 1.5rem;
            padding: 2rem;
            color: white;
        }

        .next-event-heading {
            font-size: 1.25rem;
            font-weight: 700;
            color: #38bdf8;
            margin-bottom: 1.25rem;
        }

        .next-event-title {
            font-size: 1.9rem;
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 1.25rem;
            overflow-wrap: break-word;
        }

        .next-event-line {
            font-size: 1.3rem;
            font-weight: 600;
            margin-top: 0.5rem;
        }

        #next-organizer {
            color: #cbd5e1;
        }

        #overlay-stage.has-next #event-overlay {
            width: 64%;
            padding: 2.5rem;
        }

        #overlay-stage.has-next .overlay-title {
            font-size: 3.25rem;
        }

        body.is-portrait #overlay-stage {
            flex-direction: column;
        }

        body.is-portrait #overlay-stage.has-next #event-overlay,
        body.is-portrait #next-event {
            width: 80%;
        }

        body.is-portrait #next-event {
            margin: 1.5rem 0 0;
        }
    </style>
</head>

@php
    $screenBaseAngle = match ($screenOrientation) {
        'portrait' => 90,
        'portrait_180' => 180,
        'portrait_270' => 270,
        default => 0,
    };

    $totalAngle = ($screenBaseAngle + intval($channel->orientation ?? 0)) % 360;

    // Each case positions the element so that rotate() from transform-origin: top left fills the screen.
    // 90°:  top-right corner, swapped vw/vh dimensions
    // 180°: bottom-right corner, full dimensions
    // 270°: bottom-left corner, swapped vw/vh dimensions
    $screenStyle = match ($totalAngle) {
        90
            => 'position: absolute; top: 0; left: 100%; width: 100vh; height: 100vw; -webkit-transform-origin: top left; transform-origin: top left; -webkit-transform: rotate(90deg); transform: rotate(90deg); overflow: hidden;',
        180
            => 'position: absolute; top: 100%; left: 100%; width: 100%; height: 100%; -webkit-transform-origin: top left; transform-origin: top left; -webkit-transform: rotate(180deg); transform: rotate(180deg); overflow: hidden;',
        270
            => 'position: absolute; top: 100%; left: 0; width: 100vh; height: 100vw; -webkit-transform-origin: top left; transform-origin: top left; -webkit-transform: rotate(270deg); transform: rotate(270deg); overflow: hidden;',
        default
            => 'position: absolute; top: 0; left: 0; right: 0; bottom: 0; width: 100%; height: 100%; overflow: hidden;',
    };
@endphp

<body class="{{ in_array($totalAngle, [90, 270]) ? 'is-portrait' : '' }}">
    {{-- <x-instruckt-toolbar /> --}}

    <!-- Un-rotated Video Container (Hardware Native) -->
    <div id="video-bg"
        style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; width: 100%; height: 100%; z-index: 5; overflow: hidden; background: #000;">
        <video id="my-video" class="video-js" playsinline>
            <p class="vjs-no-js">{{ __('Please enable JavaScript to view this player.') }}</p>
        </video>
    </div>

    <!-- Rotated UI Wrapper -->
    <div id="player-wrap" style="{{ $screenStyle }} z-index: 10; pointer-events: none;">
        <div id="video-transition" class="is-visible" aria-hidden="true">
            <img src="{{ asset('favicon.svg') }}" alt="">
        </div>

        <div id="ui-container" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: 15;">
            @if ($logoUrl)
                <img id="logo" src="{{ $logoUrl }}" alt="Logo">
            @else
                <img id="logo" src="" alt="Logo" style="display:none">
            @endif
        </div>

        {{-- Image Slide Container (behind schedule overlay) --}}
        <div id="image-slide-container"
            style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: 20; display: none; overflow: hidden;">
            <img id="image-slide-img" src="" alt=""
                style="width: 100%; height: 100%; object-fit: contain; display: block;">
        </div>

        {{-- Event Overlay --}}
        <div id="overlay-stage">
            <div id="event-overlay">
                <h1 id="overlay-location" class="overlay-location">{{ $overlay['location'] }}</h1>

                <div class="overlay-main-box">
                    <div id="overlay-subtitle" class="overlay-subtitle">{{ $overlay['subtitle'] }}</div>
                    <div id="overlay-title" class="overlay-title">{{ $overlay['title'] }}</div>

                    <div class="overlay-details-grid">
                        <div class="overlay-detail-card">
                            <svg class="overlay-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <div class="overlay-detail-content">
                                <div class="overlay-detail-label">{{ __('Time') }}</div>
                                <div id="overlay-time" class="overlay-detail-value">{{ $overlay['time'] }}</div>
                            </div>
                        </div>

                        <div class="overlay-detail-card">
                            <svg class="overlay-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                            </svg>
                            <div class="overlay-detail-content">
                                <div class="overlay-detail-label">{{ __('Organizer') }}</div>
                                <div id="overlay-organizer" class="overlay-detail-value text-base whitespace-pre-line">
                                    {{ $overlay['organizer'] }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div id="next-event">
                <div class="next-event-heading">Jadwal Selanjutnya</div>
                <div id="next-title" class="next-event-title"></div>
                <div id="next-date" class="next-event-line"></div>
                <div id="next-time" class="next-event-line"></div>
                <div id="next-organizer" class="next-event-line"></div>
            </div>
        </div>

        <div id="ticker-glass">
            <div id="ticker-badge">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span id="ticker-clock" style="display: flex; flex-direction: column; line-height: 1.3;">
                    <span id="ticker-date"></span>
                    <span id="ticker-time" style="font-size: 1.4em; letter-spacing: 0.08em;"></span>
                </span>
            </div>
            <div id="ticker-bar">
                <span id="ticker-text">{{ $runningText }}</span>
            </div>
        </div>
    </div>

    <script>
        window.PLAYER_INITIAL = {
            runningText: @json($runningText),
            logoUrl: @json($logoUrl),
            overlay: @json($overlay),
            imageSlides: @json($imageSlides),
            channelSlug: @json($channel->slug ?? 'main')
        };

        // Bulletproof dynamic resizer to bypass old webview vw/vh engine bugs
        function resizeLegacyWrapper() {
            var wrap = document.getElementById('player-wrap');
            var totalAngle = {{ $totalAngle }};
            var isSwapped = totalAngle === 90 || totalAngle === 270;
            if (isSwapped) {
                wrap.style.width = window.innerHeight + 'px';
                wrap.style.height = window.innerWidth + 'px';
            } else {
                wrap.style.width = window.innerWidth + 'px';
                wrap.style.height = window.innerHeight + 'px';
            }
        }
        window.addEventListener('resize', resizeLegacyWrapper);
        window.addEventListener('orientationchange', resizeLegacyWrapper);
        document.addEventListener('DOMContentLoaded', resizeLegacyWrapper);
        // Execute immediately in case DOM is already parsed
        resizeLegacyWrapper();

        // Auto-refresh every 12 hours for TV signage (picks up playlist/settings updates)
        // Waits for the current video to finish before reloading to avoid mid-playback interruption.
        (function() {
            var REFRESH_INTERVAL = 12 * 60 * 60 * 1000; // 12 hours in ms
            var reloadPending = false;

            function doReload() {
                window.location.reload();
            }

            function scheduleReload() {
                reloadPending = true;
                // Try to wait for the video to end naturally (up to 60 s fallback)
                var video = document.getElementById('my-video');
                var fallback = setTimeout(doReload, 60000);
                if (video) {
                    var onVideoEnd = function() {
                        clearTimeout(fallback);
                        video.removeEventListener('ended', onVideoEnd);
                        video.removeEventListener('error', onVideoEnd);
                        doReload();
                    };
                    video.addEventListener('ended', onVideoEnd);
                    video.addEventListener('error', onVideoEnd);
                } else {
                    clearTimeout(fallback);
                    doReload();
                }
            }

            setTimeout(scheduleReload, REFRESH_INTERVAL);
        }());
    </script>
    {{-- Legacy fallback for Smart TV browsers that don't support ES modules --}}
    {!! App\Support\ViteLegacy::scripts(['resources/js/player.js']) !!}
</body>

</html>
