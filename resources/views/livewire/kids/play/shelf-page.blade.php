<div class="flex flex-1 flex-col gap-6">
    <x-kids.top-bar title="Tủ sách">
        <span class="flex h-14 items-center gap-1.5 rounded-2xl bg-white px-4 text-lg font-bold text-sky-900 shadow-sm"><span aria-hidden="true">📚</span>{{ $readCount }}<span class="max-sm:sr-only"> đã đọc</span></span>
    </x-kids.top-bar>

    <section>
        <h2 class="text-2xl font-bold text-sky-900">Truyện ngắn</h2>
        @foreach ($topics as $topic => $stories)
        <h3 class="mt-5 text-xl font-bold text-sky-900">{{ $topic }}</h3>
        <ul class="mt-3 grid grid-cols-2 gap-4 md:grid-cols-3">
            @foreach ($stories as $key => $story)
                @php $read = $readStories->get($key); @endphp
                <li><a href="{{ route('kids.play.story', $key) }}" class="flex h-full min-h-44 flex-col items-center justify-center gap-2 rounded-3xl bg-white p-4 text-center shadow-sm motion-safe:transition motion-safe:active:scale-95">
                    <span class="text-6xl" aria-hidden="true">{{ $story['cover'] }}</span>
                    <span class="text-xl font-bold text-sky-950">{{ $story['title'] }}</span>
                    <span class="text-lg text-emerald-800">{{ $read ? '✓ Đã đọc '.$read->feelingEmoji() : '' }}</span>
                </a></li>
            @endforeach
        </ul>
        @endforeach
    </section>

    <section class="rounded-3xl bg-white p-5 shadow-sm">
        <h2 class="text-2xl font-bold text-sky-900">Sách ở nhà</h2>
        @if ($books->isEmpty())
            <p class="mt-2 text-xl">Con đang đọc quyển nào? Nhờ bố mẹ ghi tên vào đây nhé.</p>
        @endif
        <ul class="mt-3 space-y-3">
            @foreach ($books as $book)
                <li wire:key="book-{{ $book->id }}" class="rounded-2xl border-4 border-slate-200 p-3">
                    <div class="flex items-center gap-3">
                        <span class="text-4xl" aria-hidden="true">{{ $book->read_on ? '📗' : '📕' }}</span>
                        <span class="min-w-0 flex-1 text-xl font-semibold">{{ $book->title }}</span>
                        @if ($book->read_on)
                            <span class="text-lg text-emerald-800">✓ {{ $book->read_on->format('d/m') }} {{ $book->feelingEmoji() }}</span>
                        @else
                            <button type="button" wire:click="choose('{{ $book->id }}')" class="h-14 shrink-0 rounded-2xl bg-emerald-700 px-5 text-lg font-bold text-white">Đọc xong</button>
                        @endif
                    </div>
                    @if ($choosingId === $book->id && ! $book->read_on)
                        <p class="mt-3 text-center text-xl font-semibold">Con thấy sách thế nào?</p>
                        <div class="mt-2 grid grid-cols-3 gap-3">
                            @foreach ($feelings as $key => [$emoji, $label])
                                <button type="button" wire:click="markRead('{{ $key }}')" wire:loading.attr="disabled" class="min-h-24 rounded-2xl bg-sky-100 p-2 text-lg font-semibold"><span class="block text-4xl" aria-hidden="true">{{ $emoji }}</span>{{ $label }}</button>
                            @endforeach
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>
</div>
