@props(['drawing'])

{{-- Dựng tranh từ nét đã lưu; mọi giá trị là số hoặc mã có sẵn (DrawingStrokes). --}}
<svg viewBox="0 0 {{ \App\Domain\Kids\DrawingStrokes::WIDTH }} {{ \App\Domain\Kids\DrawingStrokes::HEIGHT }}" {{ $attributes->merge(['class' => 'block w-full bg-white']) }} role="img" aria-label="Tranh vẽ ngày {{ $drawing->drawn_on->format('d/m/Y') }}">
    @foreach (\App\Domain\Kids\DrawingStrokes::shapes($drawing->strokes) as $shape)
        @if (isset($shape['stamp']))
            <text x="{{ $shape['x'] }}" y="{{ $shape['y'] }}" font-size="90" text-anchor="middle" dominant-baseline="central">{{ $shape['stamp'] }}</text>
        @else
            <path d="{{ $shape['path'] }}" stroke="{{ $shape['color'] }}" stroke-width="{{ $shape['width'] }}" fill="none" stroke-linecap="round" stroke-linejoin="round" />
        @endif
    @endforeach
</svg>
