<?php

declare(strict_types=1);

namespace App\Livewire\Kids;

use App\Actions\Kids\HomeworkPhotos;
use App\Actions\Kids\SaveKidHomework;
use App\Actions\Kids\SaveKidReminders;
use App\Actions\Kids\SaveTeacherNote;
use App\Actions\Kids\SaveTimetableDay;
use App\Enums\Kids\HomeworkPhotoKind;
use App\Enums\Kids\KidNoteKind;
use App\Http\Requests\StorePhotosRequest;
use App\Models\Kids\KidHomework;
use App\Models\Kids\KidProfile;
use App\Models\Kids\KidTimetableDay;
use App\Queries\Kids\SchoolBag;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\WithFileUploads;

/**
 * Chuyện ở lớp: bài tập, thời khóa biểu, nhận xét của cô, email nhắc (document/11-goc-cua-con.md mục 10).
 */
#[Layout('layouts.app')]
#[Title('Ở lớp')]
class KidSchoolPage extends ParentPage
{
    use WithFileUploads;

    public string $homeworkTitle = '';

    public string $homeworkDueOn = '';

    /** @var array<int, UploadedFile> Ảnh đề cô giao */
    public array $photos = [];

    /** Thứ đang sửa trong thời khóa biểu; 0 là không sửa. */
    public int $editingWeekday = 0;

    public string $morning = '';

    public string $afternoon = '';

    public string $bring = '';

    public string $noteKind = 'khen';

    public string $noteContent = '';

    public string $noteOn = '';

    public bool $eveningReminder = true;

    public bool $weeklyReport = true;

    public string $breakUntil = '';

    public function mount(KidProfile $kidProfile): void
    {
        parent::mount($kidProfile);
        $this->homeworkDueOn = now()->addDay()->toDateString();
        $this->noteOn = now()->toDateString();
        $this->eveningReminder = $kidProfile->evening_reminder;
        $this->weeklyReport = $kidProfile->weekly_report;
        $this->breakUntil = (string) $kidProfile->school_break_until?->toDateString();
    }

    public function addHomework(SaveKidHomework $saveHomework, HomeworkPhotos $homeworkPhotos): void
    {
        $validated = $this->validate([
            'homeworkTitle' => [$this->photos === [] ? 'required' : 'nullable', 'string', 'max:200'],
            'homeworkDueOn' => ['required', 'date_format:Y-m-d', 'after_or_equal:2020-01-01', 'before:2100-01-01'],
        ], attributes: ['homeworkTitle' => 'bài tập', 'homeworkDueOn' => 'ngày nộp']);

        StorePhotosRequest::makeValidator(['photos' => $this->photos], HomeworkPhotoKind::De->max(), HomeworkPhotoKind::De->max())->validate();

        // Có ảnh rồi thì khỏi bắt bố mẹ gõ lại tên bài.
        $homework = $saveHomework->handle($this->kid(), trim((string) $validated['homeworkTitle']) ?: 'Bài cô giao (xem ảnh)', CarbonImmutable::parse($validated['homeworkDueOn']));
        $homeworkPhotos->add($homework, HomeworkPhotoKind::De, $this->photos);
        $this->reset('homeworkTitle', 'photos');
    }

    public function markHomework(string $id, bool $done, SaveKidHomework $saveHomework): void
    {
        $saveHomework->mark($this->homework($id), $done);
    }

    public function deleteHomework(string $id, SaveKidHomework $saveHomework): void
    {
        $saveHomework->delete($this->homework($id));
    }

    public function editDay(int $weekday): void
    {
        abort_unless($weekday >= 1 && $weekday <= 7, 404);
        $day = $this->kid()->timetableDays()->where('weekday', $weekday)->first();
        $this->resetValidation();
        $this->editingWeekday = $weekday;
        $this->morning = implode("\n", $day->morning ?? []);
        $this->afternoon = implode("\n", $day->afternoon ?? []);
        $this->bring = (string) $day?->bring;
    }

    public function saveDay(SaveTimetableDay $saveTimetableDay): void
    {
        abort_unless($this->editingWeekday >= 1 && $this->editingWeekday <= 7, 404);
        $validated = $this->validateWithLists();
        $saveTimetableDay->handle($this->kid(), $this->editingWeekday, $validated['morning'], $validated['afternoon'], trim($this->bring) ?: null);
        $this->closeDay();
    }

    public function closeDay(): void
    {
        $this->reset('editingWeekday', 'morning', 'afternoon', 'bring');
        $this->resetValidation();
    }

    public function addNote(SaveTeacherNote $saveNote): void
    {
        $validated = $this->validate([
            'noteKind' => ['required', Rule::enum(KidNoteKind::class)],
            'noteContent' => ['required', 'string', 'max:1000'],
            'noteOn' => ['required', 'date_format:Y-m-d', 'after_or_equal:2020-01-01', 'before:2100-01-01'],
        ], attributes: ['noteKind' => 'loại nhận xét', 'noteContent' => 'nhận xét', 'noteOn' => 'ngày']);

        $saveNote->handle($this->kid(), KidNoteKind::from($validated['noteKind']), trim($validated['noteContent']), CarbonImmutable::parse($validated['noteOn']));
        $this->reset('noteContent');
    }

    public function deleteNote(string $id, SaveTeacherNote $saveNote): void
    {
        $saveNote->delete($this->kid()->teacherNotes()->findOrFail($id));
    }

    public function saveReminders(SaveKidReminders $saveReminders): void
    {
        $this->validate(['breakUntil' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2020-01-01', 'before:2100-01-01']], attributes: ['breakUntil' => 'ngày nghỉ']);
        $saveReminders->handle($this->kid(), $this->eveningReminder, $this->weeklyReport, $this->breakUntil === '' ? null : CarbonImmutable::parse($this->breakUntil));
        $this->dispatch('reminders-saved');
    }

    public function render(SchoolBag $bag): View
    {
        $kid = $this->kid();

        return view('livewire.kids.kid-school-page', [
            'kid' => $kid,
            'today' => CarbonImmutable::today(),
            'openHomework' => $bag->openHomework($kid),
            'doneHomework' => $kid->homework()->whereNotNull('done_at')->withCount('photos')->latest('done_at')->limit(5)->get(),
            'timetable' => $bag->timetable($kid)->keyBy('weekday'),
            'notes' => $kid->teacherNotes()->latest('noted_on')->latest('id')->limit(20)->get(),
            'noteKinds' => KidNoteKind::cases(),
        ]);
    }

    private function homework(string $id): KidHomework
    {
        return $this->kid()->homework()->findOrFail($id);
    }

    /**
     * Mỗi dòng (hoặc dấu phẩy) một môn.
     *
     * @return array{morning: list<string>, afternoon: list<string>}
     */
    private function validateWithLists(): array
    {
        $lists = array_map(
            fn (string $text): array => array_values(array_filter(array_map('trim', preg_split('/[\n,]+/u', $text) ?: []), fn (string $name): bool => $name !== '')),
            ['morning' => $this->morning, 'afternoon' => $this->afternoon],
        );

        validator($lists + ['bring' => $this->bring], [
            'morning' => ['array', 'max:'.KidTimetableDay::MAX_SUBJECTS],
            'afternoon' => ['array', 'max:'.KidTimetableDay::MAX_SUBJECTS],
            'morning.*' => ['string', 'max:40'],
            'afternoon.*' => ['string', 'max:40'],
            'bring' => ['nullable', 'string', 'max:200'],
        ], ['morning.max' => 'Mỗi buổi tối đa :max môn.', 'afternoon.max' => 'Mỗi buổi tối đa :max môn.', '*.max.string' => 'Tên môn dài quá.'], ['bring' => 'đồ cần mang'])->validate();

        return $lists;
    }
}
