<x-mail::message>
# Chào {{ $user->name }},

@foreach ($reports as $report)
## {{ $report['kid']->nickname }}

@if ($report['lessons'] > 0)
Tuần này con học **{{ $report['days'] }} ngày**, làm xong **{{ $report['lessons'] }} bài** và được **{{ $report['stars'] }} sao**.

<x-mail::table>
| Dạng bài | Đúng ngay lần đầu |
|:--|--:|
@foreach ($report['skills'] as $skill)
| {{ $skill['label'] }} | {{ $skill['percent'] }}% ({{ $skill['total'] }} câu) |
@endforeach
</x-mail::table>
@if ($report['missed'] !== [])
**Nên ôn thêm:** {{ implode(' · ', $report['missed']) }}

@endif
@else
Tuần này con chưa luyện bài nào trong app.

@endif
@if ($report['homeworkDone'] > 0 || $report['homeworkLate'] > 0)
**Bài tập về nhà:** xong {{ $report['homeworkDone'] }}{{ $report['homeworkLate'] > 0 ? ', còn '.$report['homeworkLate'].' bài tới hạn chưa xong' : '' }}.

@endif
@if ($report['tests'] !== [])
**Đề đã làm**

@foreach ($report['tests'] as $test)
- {{ $test }}
@endforeach

@endif
@if ($report['books'] !== [])
**Đọc xong:** {{ implode(', ', $report['books']) }}.

@endif
@if ($report['drawings'] > 0)
**Nhật ký vẽ:** thêm {{ $report['drawings'] }} bức tranh.

@endif
@if ($report['notes'] !== [])
**Nhận xét của cô**

@foreach ($report['notes'] as $note)
- {{ $note->noted_on->format('d/m') }} · {{ $note->kind->label() }}: {{ $note->content }}
@endforeach

@endif
@endforeach
<x-mail::button :url="route('kids.results', $reports[0]['kid'])" color="success">
Xem kết quả
</x-mail::button>

Không muốn nhận email này? Tắt "Báo cáo tuần" trong mục Ở lớp của con.
</x-mail::message>
