<?php

use App\Models\Channel;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->actingAs(User::factory()->create());
});

test('a channel can be created as a room with a photo', function () {
    $this->post(route('admin.channels.store'), [
        'name' => 'Lobby Gedung B',
        'orientation' => 0,
        'is_room' => '1',
        'photo' => UploadedFile::fake()->image('ruang.jpg'),
    ])->assertSessionHasNoErrors();

    $channel = Channel::query()->where('slug', 'lobby-gedung-b')->sole();
    expect($channel->is_room)->toBeTrue();
    Storage::disk('public')->assertExists($channel->photo_path);
});

test('a channel is not a room by default', function () {
    $this->post(route('admin.channels.store'), ['name' => 'TV Lobi', 'orientation' => 0]);

    expect(Channel::query()->where('slug', 'tv-lobi')->sole()->is_room)->toBeFalse();
});

test('replacing a room photo or deleting the channel removes the old file', function () {
    $oldPath = UploadedFile::fake()->image('lama.jpg')->store('rooms', 'public');
    $channel = Channel::factory()->room()->create(['photo_path' => $oldPath]);

    $this->put(route('admin.channels.update', $channel), [
        'name' => 'Nama Baru',
        'slug' => $channel->slug,
        'is_room' => '0',
        'photo' => UploadedFile::fake()->image('baru.png'),
    ])->assertSessionHasNoErrors();

    $channel->refresh();
    expect($channel->name)->toBe('Nama Baru')->and($channel->is_room)->toBeFalse();
    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertExists($channel->photo_path);

    $this->delete(route('admin.channels.destroy', $channel));
    Storage::disk('public')->assertMissing($channel->photo_path);
});

test('a room photo must be an image', function () {
    $this->post(route('admin.channels.store'), [
        'name' => 'Ruang X',
        'orientation' => 0,
        'photo' => UploadedFile::fake()->create('ruang.pdf', 10, 'application/pdf'),
    ])->assertSessionHasErrors('photo');
});
