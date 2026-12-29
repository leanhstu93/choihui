@props(['item', 'today'])

<a href="{{ $item->url }}" @if (! str_contains($item->url, '/lich-am')) wire:navigate @endif class="flex items-center gap-3 px-4 py-3">
    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gray-100 text-xl" aria-hidden="true">{{ $item->icon }}</span>
    <span class="min-w-0 flex-1">
        <span class="block break-words font-medium">{{ $item->title }}</span>
        @if ($item->detail) <span class="block text-sm text-gray-500">{{ $item->detail }}</span> @endif
    </span>
    <span class="shrink-0 text-right">
        @if ($item->amount !== null) <span class="block font-medium">{{ $item->isEstimate ? '~' : '' }}@money($item->amount)</span> @endif
        @if ($item->daysFrom($today) !== 0) <span @class(['block text-sm', 'font-medium text-red-700' => $item->daysFrom($today) < 0, 'text-gray-500' => $item->daysFrom($today) > 0])>{{ $item->countdown($today) }}</span> @endif
    </span>
</a>
