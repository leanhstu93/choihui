<div class="space-y-4" x-data="photoPicker(2000)">
    <a href="{{ route('kids.school', $kid) }}" wire:navigate class="inline-block py-1 text-sm font-medium text-emerald-700">‹ Ở lớp</a>

    <section class="rounded-2xl bg-white p-4 shadow-sm">
        <h1 class="text-xl font-semibold">{{ $homework->title }}</h1>
        <p class="mt-1 text-sm text-gray-600">
            @if ($homework->review === \App\Enums\Kids\HomeworkReview::Dat) <span class="font-medium text-emerald-800">✓ Đạt</span>
            @elseif ($homework->done_at) <span class="font-medium text-amber-800">{{ $kid->nickname }} nộp lúc {{ $homework->done_at->format('H:i d/m') }}, chờ chấm</span>
            @elseif ($homework->review) <span class="font-medium text-amber-800">Đang làm lại</span>
            @else Chưa nộp
            @endif
            · {{ $homework->dueLabel($today) }}
        </p>
    </section>

    <p x-show="busy" x-cloak role="status" class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-900">Đang tải ảnh lên...</p>
    <p x-show="failed" x-cloak role="alert" class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">Không tải được ảnh, vui lòng thử lại.</p>
    @foreach ([...$errors->get('photos'), ...\Illuminate\Support\Arr::flatten($errors->get('photos.*'))] as $message)
        <p role="alert" class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</p>
    @endforeach

    @foreach ([
        ['kind' => \App\Enums\Kids\HomeworkPhotoKind::Bai, 'title' => '✍️ Bài '.$kid->nickname.' làm', 'button' => 'Chụp bài của con', 'empty' => 'Con làm ra giấy thì bạn chụp lên đây. Con cũng tự viết lên đề hoặc chụp được trên máy của con.'],
        ['kind' => \App\Enums\Kids\HomeworkPhotoKind::De, 'title' => '📄 Đề cô giao', 'button' => 'Thêm ảnh đề', 'empty' => 'Chụp đề để con mở ra xem và viết lên.'],
    ] as $group)
        @php $groupPhotos = $photosByKind->get($group['kind']->value, collect()); @endphp
        <section class="space-y-3 rounded-2xl bg-white p-4 shadow-sm" wire:key="group-{{ $group['kind']->value }}">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-semibold">{{ $group['title'] }}</h2>
                @if ($groupPhotos->count() < $group['kind']->max())
                    <label class="shrink-0 cursor-pointer rounded-lg border border-emerald-700 px-3 py-2 text-sm font-semibold text-emerald-800 focus-within:ring-2 focus-within:ring-emerald-600">📷 {{ $group['button'] }}
                        <input type="file" accept="image/jpeg,image/png,image/webp" multiple class="sr-only" x-bind:disabled="busy" x-on:change="$wire.uploadKind = '{{ $group['kind']->value }}'; pick($event)">
                    </label>
                @endif
            </div>
            @if ($groupPhotos->isEmpty())
                <p class="rounded-lg bg-gray-50 px-4 py-3 text-sm text-gray-600">{{ $group['empty'] }}</p>
            @else
                <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach ($groupPhotos as $photo)
                        <li wire:key="photo-{{ $photo->id }}">
                            <a href="{{ $photo->url('kids.homework.photo') }}" target="_blank" rel="noopener"><img src="{{ $photo->url('kids.homework.photo') }}" alt="{{ $group['title'] }}, ảnh {{ $loop->iteration }}. Bấm để xem lớn" loading="lazy" class="aspect-[3/4] w-full rounded-lg bg-gray-100 object-contain"></a>
                            <div class="mt-1 flex justify-between text-sm">
                                <button type="button" wire:click="rotatePhoto('{{ $photo->id }}')" wire:loading.attr="disabled" class="px-1 py-2 font-medium text-emerald-700">↻ Xoay</button>
                                <button type="button" wire:click="deletePhoto('{{ $photo->id }}')" wire:confirm="Xóa ảnh này?" class="px-1 py-2 text-gray-500">Xóa</button>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endforeach

    <section class="space-y-3 rounded-2xl bg-white p-4 shadow-sm">
        <h2 class="font-semibold">Chấm bài</h2>
        <x-field label="Lời nhắn cho con (không bắt buộc)" name="note"><textarea id="note" rows="2" maxlength="300" wire:model="note" placeholder="Con viết đẹp lắm. Câu 3 con đọc lại đề nhé." class="w-full rounded-lg border-gray-300 focus:border-emerald-600 focus:ring-emerald-600"></textarea></x-field>
        <div class="grid grid-cols-2 gap-3">
            <button type="button" wire:click="review('lam_lai')" wire:loading.attr="disabled" class="rounded-lg border border-amber-500 px-4 py-3 text-sm font-semibold text-amber-900">Làm lại</button>
            <button type="button" wire:click="review('dat')" wire:loading.attr="disabled" class="rounded-lg bg-emerald-700 px-4 py-3 text-sm font-semibold text-white">Đạt</button>
        </div>
        <p class="text-sm text-gray-500">Bấm "Làm lại" thì bài trở về danh sách của con kèm lời nhắn.</p>
    </section>

    <button type="button" wire:click="deleteHomework" wire:confirm="Xóa bài tập này cùng mọi ảnh của nó?" class="w-full py-3 text-center text-sm text-red-600">Xóa bài tập</button>
</div>
