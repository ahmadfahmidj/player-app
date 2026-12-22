<?php

namespace App\Http\Controllers;

use App\Models\ImageSlide;
use App\Models\Setting;
use Illuminate\View\View;

class PlayerController extends Controller
{
    public function index(): View
    {
        $channel = \App\Models\Channel::where('is_main', true)->firstOrFail();

        return $this->renderPlayer($channel);
    }

    public function show(string $slug): \Illuminate\View\View|\Illuminate\Http\RedirectResponse
    {
        $channel = \App\Models\Channel::where('slug', $slug)->first();
        if (! $channel) {
            return redirect()->route('player');
        }

        return $this->renderPlayer($channel);
    }

    private function renderPlayer(\App\Models\Channel $channel): View
    {
        $cid = $channel->id;
        $runningText = Setting::get($cid, 'running_text', 'Selamat datang di Rumah Sakit');
        $logoPath = Setting::get($cid, 'logo_path');
        $logoUrl = $logoPath ? asset('storage/'.$logoPath) : null;

        $overlay = $channel->currentOverlay();

        $screenOrientation = Setting::get($cid, 'screen_orientation', 'landscape');

        $imageSlides = ImageSlide::where('channel_id', $cid)
            ->orderBy('order')
            ->get()
            ->map(fn (ImageSlide $s) => ['url' => $s->url, 'duration' => $s->duration])
            ->values()
            ->all();

        return view('player', compact('runningText', 'logoUrl', 'overlay', 'channel', 'screenOrientation', 'imageSlides'));
    }
}
