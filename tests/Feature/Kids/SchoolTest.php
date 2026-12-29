<?php

declare(strict_types=1);

use App\Actions\Kids\StartPractice;
use App\Enums\Kids\KidSkill;
use App\Enums\Kids\KidSubject;
use App\Http\Middleware\Kids\ConfineToKidMode;
use App\Livewire\Kids\KidSchoolPage;
use App\Livewire\Kids\KidSkillsPage;
use App\Livewire\Kids\Play\SchoolPage;
use App\Mail\Kids\EveningBagMail;
use App\Mail\Kids\WeeklyKidReportMail;
use App\Models\Kids\KidHomework;
use App\Models\Kids\KidProfile;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

/*
 * Môn học, chuyện ở lớp và email (document/11-goc-cua-con.md mục 10). 28/12/2026 là thứ 2.
 */

beforeEach(function () {
    Mail::fake();
    $this->travelTo('2026-12-28 09:00:00');
    $this->actingAs($this->user = User::factory()->create());
    $this->kid = KidProfile::factory()->for($this->user)->create();
    $this->tuesday = fn (KidProfile $kid) => $kid->timetableDays()->create(['weekday' => 2, 'morning' => ['Toán', 'Tiếng Việt'], 'afternoon' => ['Toán'], 'bring' => 'Màu vẽ']);
});

test('subjects are practised separately and share the daily star limit', function () {
    $this->kid->skills()->create(['skill' => KidSkill::DienTu, 'enabled' => true]);
    $kid = $this->kid->fresh();
    $maths = app(StartPractice::class)->handle($kid);
    $vietnamese = app(StartPractice::class)->handle($kid, KidSubject::TiengViet);

    expect($maths->id)->not->toBe($vietnamese->id)
        ->and($vietnamese->questions()->pluck('skill')->unique()->all())->toBe([KidSkill::DienTu])
        ->and($maths->questions()->pluck('skill')->contains(KidSkill::DienTu))->toBeFalse();

    $this->withCookie(ConfineToKidMode::COOKIE, "{$this->user->id}|{$kid->id}");
    $this->get('/be/hoc')->assertOk()->assertSeeInOrder(['Toán', 'Tiếng Việt']);
    $this->get('/be/hoc/tieng_viet')->assertOk()->assertSee('Học Tiếng Việt');
    $this->get('/be/hoc/su')->assertNotFound();
});

test('a single subject opens directly and a switched off one leads back', function () {
    $this->withCookie(ConfineToKidMode::COOKIE, "{$this->user->id}|{$this->kid->id}");

    $this->get('/be/hoc')->assertRedirect(route('kids.play.practice', 'toan'));
    $this->get('/be/hoc/tieng_viet')->assertRedirect(route('kids.play.subjects'));
});

test('parents can read every Vietnamese question before switching it on', function () {
    expect($this->kid->subjects())->toBe([KidSubject::Toan]);

    Livewire::test(KidSkillsPage::class, ['kidProfile' => $this->kid])
        ->assertDontSee('Đàn cá bơi dưới nước.')
        ->call('togglePreview', 'dien_tu')->assertSee('Đàn cá bơi dưới nước.')
        ->call('togglePreview', 'khong_co')->assertOk();
});

test('parents enter the timetable, homework and teacher notes', function () {
    $page = Livewire::test(KidSchoolPage::class, ['kidProfile' => $this->kid])
        ->call('editDay', 2)->set('morning', "Toán\n Tiếng Việt \n\n")->set('afternoon', 'Vẽ, Nhạc')->set('bring', 'Màu vẽ')->call('saveDay')->assertHasNoErrors()
        ->set('homeworkTitle', 'Toán trang 45')->set('homeworkDueOn', '2026-12-29')->call('addHomework')->assertHasNoErrors()->assertSee('Nộp ngày mai')
        ->set('noteContent', 'Hăng hái phát biểu')->call('addNote')->assertHasNoErrors()->assertSee('Hăng hái phát biểu');

    expect($this->kid->timetableDays()->sole()->only('weekday', 'morning', 'afternoon', 'bring'))->toBe(['weekday' => 2, 'morning' => ['Toán', 'Tiếng Việt'], 'afternoon' => ['Vẽ', 'Nhạc'], 'bring' => 'Màu vẽ']);

    $page->call('editDay', 2)->set('morning', implode("\n", range(1, 9)))->call('saveDay')->assertHasErrors('morning')
        ->set('morning', '')->set('afternoon', '')->call('saveDay')->assertHasNoErrors();
    expect($this->kid->timetableDays()->count())->toBe(0);
});

test('a kid ticks homework and sees what to pack for the next school day', function () {
    ($this->tuesday)($this->kid);
    $homework = $this->kid->homework()->create(['title' => 'Tập đọc', 'due_on' => '2026-12-29']);
    $page = Livewire::withCookies([ConfineToKidMode::COOKIE => "{$this->user->id}|{$this->kid->id}"])->test(SchoolPage::class)
        ->assertSee('Cho ngày mai, thứ 3 29/12')->assertSee('Sách vở Toán')->assertSee('Màu vẽ')->assertSee('Nộp ngày mai')
        ->call('mark', $homework->id, true)->assertSee('Con làm hết bài tập rồi!');
    expect($homework->fresh()->done_at)->not->toBeNull();

    $page->call('mark', $homework->id, false);
    expect($homework->fresh()->done_at)->toBeNull();

    // Đang nghỉ tới thứ 3 thì buổi học tới là thứ 3 tuần sau.
    $this->kid->forceFill(['school_break_until' => '2026-12-29'])->save();
    Livewire::withCookies([ConfineToKidMode::COOKIE => "{$this->user->id}|{$this->kid->id}"])->test(SchoolPage::class)->assertSee('Cho thứ 3 05/01');
});

test('another account cannot touch school records', function () {
    $homework = $this->kid->homework()->create(['title' => 'Tập đọc', 'due_on' => '2026-12-29']);
    $this->actingAs(User::factory()->create());

    $this->get(route('kids.school', $this->kid))->assertNotFound();
    expect(KidHomework::query()->find($homework->id))->toBeNull();
});

test('the evening mail goes out once, only before a school day', function (array $profile, string $date, bool $sent) {
    ($this->tuesday)($this->kid);
    $this->kid->forceFill($profile)->save();
    Auth::logout();

    foreach (range(1, 2) as $run) {
        $this->artisan('kids:send-evening-bag', ['--date' => $date])->assertSuccessful();
    }

    Mail::assertSentCount($sent ? 1 : 0);
})->with([
    'day before school' => [[], '2026-12-28', true],
    'no school tomorrow' => [[], '2026-12-29', false],
    'last day of the break' => [['school_break_until' => '2026-12-29'], '2026-12-28', false],
    'break over' => [['school_break_until' => '2026-12-28'], '2026-12-28', true],
    'switched off' => [['evening_reminder' => false], '2026-12-28', false],
]);

test('each parent gets only their own kids in the evening mail', function () {
    ($this->tuesday)($this->kid);
    $this->kid->homework()->create(['title' => 'Toán trang 45', 'due_on' => '2026-12-29']);
    $this->actingAs($other = User::factory()->create());
    ($this->tuesday)(KidProfile::factory()->for($other)->create(['nickname' => 'Bé Bo']));
    Auth::logout();

    $this->artisan('kids:send-evening-bag')->assertSuccessful();

    Mail::assertSent(EveningBagMail::class, function (EveningBagMail $mail) {
        if (! $mail->hasTo($this->user->email)) {
            return false;
        }
        $mail->assertHasSubject('Soạn cặp cho Bé Na: ngày mai thứ 3');
        $mail->assertSeeInHtml('Toán trang 45')->assertSeeInHtml('Màu vẽ')->assertDontSeeInHtml('Bé Bo');

        return true;
    });
    Mail::assertSentCount(2);
});

test('the weekly report sums up the week without anyone signed in', function () {
    finishKidLesson($this->kid, 2);
    $this->kid->teacherNotes()->create(['noted_on' => '2026-12-30', 'kind' => 'khen', 'content' => 'Viết đẹp']);
    $this->actingAs($quiet = User::factory()->create());
    KidProfile::factory()->for($quiet)->create();
    Auth::logout();

    foreach (range(1, 2) as $run) {
        $this->artisan('kids:send-weekly-report', ['--date' => '2027-01-03'])->assertSuccessful();
    }

    Mail::assertSentCount(1);
    Mail::assertSent(WeeklyKidReportMail::class, function (WeeklyKidReportMail $mail) {
        $mail->assertHasSubject('Tuần học của Bé Na (28/12 – 03/01)');
        $mail->assertSeeInHtml('1 ngày')->assertSeeInHtml('10 sao')->assertSeeInHtml('Viết đẹp')->assertSeeInHtml('Nên ôn thêm');

        return $mail->hasTo($this->user->email);
    });
});
