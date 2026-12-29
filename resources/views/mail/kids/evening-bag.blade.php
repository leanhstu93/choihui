<x-mail::message>
# Chào {{ $user->name }},

@foreach ($kids as $row)
## {{ $row['kid']->nickname }}

@if ($row['day'])
@if ($row['day']->morning !== [])
**Sáng:** {{ implode(' · ', $row['day']->morning) }}

@endif
@if ($row['day']->afternoon !== [])
**Chiều:** {{ implode(' · ', $row['day']->afternoon) }}

@endif
@if ($row['day']->bring)
**Nhớ mang:** {{ $row['day']->bring }}

@endif
@endif
@if ($row['homework']->isNotEmpty())
**Bài tập chưa xong**

@foreach ($row['homework'] as $homework)
- {{ $homework->title }} ({{ $homework->dueLabel($today) }})
@endforeach

@endif
@endforeach
<x-mail::button :url="route('kids.school', $kids[0]['kid'])" color="success">
Mở {{ config('app.name') }}
</x-mail::button>

Con đang nghỉ học? Đặt "Nghỉ đến ngày" hoặc tắt email này trong mục Ở lớp của con.
</x-mail::message>
