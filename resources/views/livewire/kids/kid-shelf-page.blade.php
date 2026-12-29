<div class="space-y-4">
    <x-kids.parent-header :kid="$kid" current="kids.shelf" />

    <section class="space-y-3 rounded-2xl bg-white p-4 shadow-sm">
        <h2 class="font-semibold">📚 Sách {{ $kid->nickname }} đọc</h2>
        <form wire:submit="addBook" class="grid items-start gap-3 sm:grid-cols-[1fr_auto]">
            <x-field label="Thêm sách ở nhà" name="bookTitle" hint="Con đọc xong thì tự bấm và chọn thích hay không."><input id="bookTitle" type="text" maxlength="100" autocomplete="off" placeholder="Dế Mèn phiêu lưu ký" wire:model="bookTitle" class="w-full rounded-lg border-gray-300 focus:border-emerald-600 focus:ring-emerald-600"></x-field>
            <button type="submit" wire:loading.attr="disabled" class="rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white sm:mt-6">Thêm</button>
        </form>
        @if ($books->isEmpty())
            <p class="rounded-lg bg-gray-50 px-4 py-3 text-sm text-gray-600">Chưa có cuốn nào. Trong app có sẵn {{ count(\App\Domain\Kids\StoryShelf::STORIES) }} truyện ngắn, con đọc xong sẽ hiện ở đây.</p>
        @endif
        <ul class="divide-y divide-gray-100">
            @foreach ($books as $book)
                <li wire:key="book-{{ $book->id }}" class="flex items-center gap-3 py-2">
                    <span class="text-xl" aria-hidden="true">{{ $book->read_on ? ($book->feelingEmoji() ?: '📗') : '📕' }}</span>
                    <span class="min-w-0 flex-1"><span class="block font-medium">{{ $book->title }}</span><span class="text-sm text-gray-500">{{ $book->read_on ? 'Đọc xong '.$book->read_on->format('d/m/Y') : 'Chưa đọc xong' }}{{ $book->story_key ? ' · truyện trong app' : '' }}</span></span>
                    <button type="button" wire:click="deleteBook('{{ $book->id }}')" wire:confirm="Xóa cuốn này khỏi tủ sách?" class="px-2 py-2 text-sm text-gray-500" aria-label="Xóa {{ $book->title }}">Xóa</button>
                </li>
            @endforeach
        </ul>
    </section>

    <section class="space-y-3 rounded-2xl bg-white p-4 shadow-sm">
        <div class="flex items-baseline justify-between"><h2 class="font-semibold">🎨 Nhật ký vẽ</h2><p class="text-sm text-gray-500">{{ $drawings->count() }}/{{ \App\Models\Kids\KidDrawing::MAX_PER_KID }} tranh</p></div>
        @if ($drawings->isEmpty())
            <p class="rounded-lg bg-gray-50 px-4 py-3 text-sm text-gray-600">Tranh {{ $kid->nickname }} vẽ sẽ hiện ở đây, kèm tâm trạng hôm đó.</p>
        @endif
        <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            @foreach ($drawings as $drawing)
                <li wire:key="drawing-{{ $drawing->id }}" class="overflow-hidden rounded-xl border border-gray-200">
                    <x-kids.drawing :drawing="$drawing" />
                    <div class="flex items-center justify-between border-t border-gray-100 px-2 text-sm"><span>{{ $drawing->moodEmoji() }} {{ $drawing->drawn_on->format('d/m') }}<span class="sr-only"> {{ $drawing->moodLabel() }}</span></span><button type="button" wire:click="deleteDrawing('{{ $drawing->id }}')" wire:confirm="Xóa bức tranh này?" class="py-2 text-gray-500">Xóa</button></div>
                </li>
            @endforeach
        </ul>
    </section>

    <section class="flex items-center gap-3 rounded-2xl bg-white p-4 shadow-sm">
        <span class="text-3xl" aria-hidden="true">{{ $pet?->emoji() ?? '🥚' }}</span>
        <p class="text-sm text-gray-700">@if ($pet) <strong>{{ $pet->name }}</strong> · {{ $stage['name'] }}, đã ăn {{ $pet->meals }} bữa. @else {{ $kid->nickname }} chưa nhận nuôi bạn thú nào. @endif Mỗi bài học xong là một bữa ăn cho thú; nghỉ học vài hôm thú cũng không ốm hay bỏ đi.</p>
    </section>
</div>
