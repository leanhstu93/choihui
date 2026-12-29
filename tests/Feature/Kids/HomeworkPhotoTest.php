<?php

declare(strict_types=1);

use App\Actions\Backup\RestoreBackup;
use App\Actions\Kids\DeleteKidProfile;
use App\Actions\Kids\HomeworkPhotos;
use App\Enums\Kids\HomeworkPhotoKind;
use App\Enums\Kids\HomeworkReview;
use App\Http\Middleware\Kids\ConfineToKidMode;
use App\Livewire\Kids\KidHomeworkPage;
use App\Livewire\Kids\KidSchoolPage;
use App\Livewire\Kids\Play\HomeworkPage;
use App\Livewire\Kids\Play\SchoolPage;
use App\Models\Kids\KidHomework;
use App\Models\Kids\KidHomeworkPhoto;
use App\Models\Kids\KidProfile;
use App\Models\User;
use App\Queries\UserBackup;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
 * Ảnh đề, ảnh bài làm và chấm bài (document/11-goc-cua-con.md mục 12).
 */

beforeEach(function () {
    Storage::fake(KidHomeworkPhoto::DISK);
    $this->travelTo('2026-12-29 09:00:00');
    $this->actingAs($this->user = User::factory()->create());
    $this->kid = KidProfile::factory()->for($this->user)->create();
    $this->homework = $this->kid->homework()->create(['title' => 'Đề ôn', 'due_on' => '2026-12-30']);
    $this->photo = fn (HomeworkPhotoKind $kind, ?KidHomework $homework = null): KidHomeworkPhoto => app(HomeworkPhotos::class)->add($homework ?? $this->homework, $kind, [UploadedFile::fake()->image('a.jpg', 40, 20)])[0];
    $this->cookies = [ConfineToKidMode::COOKIE => "{$this->user->id}|{$this->kid->id}"];
    $this->files = fn (): int => count(Storage::disk(KidHomeworkPhoto::DISK)->allFiles("kids/{$this->user->id}"));
});

test('parents add homework from photos without typing a title', function () {
    Livewire::test(KidSchoolPage::class, ['kidProfile' => $this->kid])
        ->call('addHomework')->assertHasErrors('homeworkTitle')
        ->set('photos', [UploadedFile::fake()->image('1.jpg'), UploadedFile::fake()->image('2.jpg')])->call('addHomework')->assertHasNoErrors()
        ->assertSee('Bài cô giao (xem ảnh)')->assertSee('2 ảnh')
        ->set('photos', [UploadedFile::fake()->create('virus.svg', 5, 'image/svg+xml')])->call('addHomework')->assertHasErrors('photos.0');

    expect($this->kid->homework()->count())->toBe(2)->and(KidHomeworkPhoto::query()->pluck('kind')->unique()->all())->toBe([HomeworkPhotoKind::De]);
});

test('a kid sends work, replaces it and hands it in', function () {
    ($this->photo)(HomeworkPhotoKind::De);
    $this->withCookies($this->cookies);
    $url = route('kids.play.homework.photo.store', $this->homework->id);

    $this->get(route('kids.play.homework', $this->homework->id))->assertOk()->assertSee('Nộp bài')->assertSee('Đề 1');
    $first = $this->post($url, ['photo' => UploadedFile::fake()->image('a.jpg')], ['Accept' => 'application/json'])->assertOk()->json('id');
    $this->post($url, ['photo' => UploadedFile::fake()->image('b.jpg'), 'replaces' => $first], ['Accept' => 'application/json'])->assertOk();
    $this->post($url, ['photo' => UploadedFile::fake()->create('a.pdf', 5)], ['Accept' => 'application/json'])->assertUnprocessable();

    $work = $this->homework->photos()->where('kind', HomeworkPhotoKind::Bai)->sole();
    expect($work->id)->not->toBe($first)->and(($this->files)())->toBe(2);
    $this->get(route('kids.play.homework.photo', $work->id))->assertOk();

    Livewire::withCookies($this->cookies)->test(HomeworkPage::class, ['homeworkId' => $this->homework->id])->call('finish')->assertRedirect(route('kids.play.school'));
    expect($this->homework->fresh()->done_at)->not->toBeNull();
});

test('a replacement never removes the sheet of the teacher', function () {
    $sheet = ($this->photo)(HomeworkPhotoKind::De);
    $this->withCookies($this->cookies)->post(route('kids.play.homework.photo.store', $this->homework->id), ['photo' => UploadedFile::fake()->image('a.jpg'), 'replaces' => $sheet->id], ['Accept' => 'application/json'])->assertOk();

    expect($sheet->fresh())->not->toBeNull();
});

test('work goes back with a note, then passes and is locked', function () {
    $this->homework->forceFill(['done_at' => now()])->save();
    $page = Livewire::test(KidHomeworkPage::class, ['kidProfile' => $this->kid, 'homeworkId' => $this->homework->id])
        ->set('note', 'Xem lại câu 3')->call('review', 'lam_lai')->assertHasNoErrors()->assertSee('Đang làm lại');
    expect($this->homework->fresh()->done_at)->toBeNull();

    $kidPage = Livewire::withCookies($this->cookies)->test(HomeworkPage::class, ['homeworkId' => $this->homework->id])->assertSee('Xem lại câu 3')->call('finish');
    expect($this->homework->fresh()->review)->toBeNull();

    $page->set('note', '')->call('review', 'dat');
    $this->homework->refresh();
    expect($this->homework->review)->toBe(HomeworkReview::Dat);

    Livewire::withCookies($this->cookies)->test(SchoolPage::class)->assertSee('Đạt')->call('mark', $this->homework->id, false);
    expect($this->homework->fresh()->done_at)->not->toBeNull();
    $this->withCookies($this->cookies)->post(route('kids.play.homework.photo.store', $this->homework->id), ['photo' => UploadedFile::fake()->image('a.jpg')], ['Accept' => 'application/json'])->assertUnprocessable();
});

test('parents add photos of the work, turn them upright and delete them', function () {
    $page = Livewire::test(KidHomeworkPage::class, ['kidProfile' => $this->kid, 'homeworkId' => $this->homework->id])
        ->set('uploadKind', 'bai')->set('photos', [UploadedFile::fake()->image('a.jpg', 40, 20)])->assertHasNoErrors();
    $photo = $this->homework->photos()->sole();
    $page->call('rotatePhoto', $photo->id)->assertHasNoErrors();

    $path = $photo->fresh()->path;
    expect($path)->not->toBe($photo->path)
        ->and(array_slice(getimagesize(Storage::disk(KidHomeworkPhoto::DISK)->path($path)), 0, 2))->toBe([20, 40])
        ->and(($this->files)())->toBe(1);

    $page->set('photos', array_fill(0, 10, UploadedFile::fake()->image('b.jpg')))->assertHasErrors('photos')
        ->call('deletePhoto', $photo->id);
    expect(($this->files)())->toBe(0);
});

test('photos stay with their own account and their own kid', function () {
    $photo = ($this->photo)(HomeworkPhotoKind::De);
    $sibling = KidProfile::factory()->for($this->user)->create();
    $siblingPhoto = ($this->photo)(HomeworkPhotoKind::De, $sibling->homework()->create(['title' => 'Của em', 'due_on' => '2026-12-30']));

    $this->get(route('kids.homework.photo', $photo))->assertOk();

    $this->withCookies($this->cookies);
    $this->get(route('kids.homework.photo', $photo))->assertRedirect(route('kids.play.home'));
    $this->get(route('kids.play.homework.photo', $siblingPhoto->id))->assertNotFound();
    $this->get(route('kids.play.homework', $siblingPhoto->kid_homework_id))->assertNotFound();
});

test('homework opens only under its own kid', function () {
    $sibling = KidProfile::factory()->for($this->user)->create();

    $this->get(route('kids.homework', [$sibling, $this->homework->id]))->assertNotFound();
});

test('another account cannot open the photos', function () {
    $photo = ($this->photo)(HomeworkPhotoKind::De);
    $this->actingAs(User::factory()->create());

    $this->get(route('kids.homework.photo', $photo))->assertNotFound();
    $this->get(route('kids.homework', [$this->kid, $this->homework->id]))->assertNotFound();
});

test('files go away with the homework, the profile, a restore and the account', function (Closure $remove) {
    ($this->photo)(HomeworkPhotoKind::De);
    $remove($this);

    expect(($this->files)())->toBe(0);
})->with([
    'homework' => [fn ($test) => Livewire::test(KidHomeworkPage::class, ['kidProfile' => $test->kid, 'homeworkId' => $test->homework->id])->call('deleteHomework')],
    'profile' => [fn ($test) => app(DeleteKidProfile::class)->handle($test->kid, $test->kid->nickname)],
    'restore' => [fn ($test) => app(RestoreBackup::class)->handle($test->user, json_decode((string) json_encode(app(UserBackup::class)->export($test->user)), true))],
    'account' => [fn ($test) => $test->user->delete()],
]);

test('the review survives a backup', function () {
    $this->homework->forceFill(['review' => HomeworkReview::LamLai, 'review_note' => 'Câu 3'])->save();
    app(RestoreBackup::class)->handle($this->user, json_decode((string) json_encode(app(UserBackup::class)->export($this->user)), true));

    expect(KidHomework::query()->sole())->review->toBe(HomeworkReview::LamLai)->review_note->toBe('Câu 3');
});
