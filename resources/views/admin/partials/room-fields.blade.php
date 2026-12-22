<input type="hidden" name="is_room" value="0">
<label class="flex items-start gap-2 cursor-pointer mb-3">
    <input type="checkbox" name="is_room" value="1" @checked($channel?->is_room)
        class="mt-1 rounded border-gray-400 text-orange-500 focus:ring-orange-400">
    <span class="text-sm text-gray-700">
        <span class="font-medium">{{ __('This channel is a meeting room') }}</span>
        <span class="block text-xs text-gray-500">{{ __('The channel name is shown as the room name, and the public can request a schedule for it.') }}</span>
    </span>
</label>

<label class="block text-sm font-medium text-gray-700 mb-1">{{ __('Room photo') }}</label>
@if ($channel?->photo_url)
    <img src="{{ $channel->photo_url }}" alt="" class="h-24 rounded border border-gray-300 object-cover mb-2">
@endif
<input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp" class="w-full text-sm text-gray-700 file:mr-3 file:rounded file:border file:border-solid file:border-gray-300 file:bg-gray-100 file:px-3 file:py-1.5 file:text-sm file:text-gray-700">
@if ($channel?->photo_url)
    <p class="text-xs text-gray-500 mt-1">{{ __('Leave empty to keep the current photo.') }}</p>
@endif
