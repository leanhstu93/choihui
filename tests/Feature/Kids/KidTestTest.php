<?php

declare(strict_types=1);

use App\Actions\Backup\RestoreBackup;
use App\Actions\Kids\SaveKidTest;
use App\Actions\Kids\TakeKidTest;
use App\Enums\Kids\KidTestSubject;
use App\Exceptions\KidsActionException;
use App\Http\Middleware\Kids\ConfineToKidMode;
use App\Livewire\Kids\KidTestPage;
use App\Livewire\Kids\KidTestsPage;
use App\Models\Kids\KidProfile;
use App\Models\Kids\KidTest;
use App\Models\Kids\KidTestAttempt;
use App\Models\User;
use App\Queries\Kids\KidPlayTime;
use App\Queries\Kids\WeeklyKidReport;
use App\Queries\UserBackup;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

/*
 * Đề bố mẹ nhập, con làm, app chấm (document/11-goc-cua-con.md mục 13).
 */

beforeEach(function () {
    $this->travelTo('2026-12-29 09:00:00');
    // Để postJson cũng gửi cookie chế độ trẻ em.
    $this->withCredentials();
    $this->actingAs($this->user = User::factory()->create());
    $this->kid = KidProfile::factory()->for($this->user)->create();
    $this->test = app(SaveKidTest::class)->create($this->kid, 'Đề nhỏ', KidTestSubject::TinHoc);

    foreach (range(1, 4) as $number) {
        app(SaveKidTest::class)->putQuestion($this->test, ['type' => 'chon_chu', 'prompt' => "Câu số {$number}", 'options' => ['đúng', 'sai 1', 'sai 2'], 'answer' => 'đúng', 'explain' => 'Vì thế', 'tag' => 'nhãn '.$number]);
    }

    $this->test->refresh();
    $this->take = function (int $wrong = 0, bool $onlyMissed = false): array {
        $attempt = app(TakeKidTest::class)->start($this->test->fresh(), $onlyMissed);
        $result = [];

        foreach (array_keys($attempt->questions) as $index) {
            $result = app(TakeKidTest::class)->answer($attempt, $index, $index < $wrong ? 'sai 1' : 'đúng');
        }

        return $result['finished'];
    };
    $this->cookie = "{$this->user->id}|{$this->kid->id}";
});

test('parents write a test question by question', function () {
    $page = Livewire::test(KidTestsPage::class, ['kidProfile' => $this->kid])
        ->call('create')->assertHasErrors('title')
        ->set('title', 'Đề Toán')->set('subject', 'toan')->call('create')->assertHasNoErrors();
    $test = $this->kid->tests()->where('title', 'Đề Toán')->sole();
    $page->assertRedirect(route('kids.test', [$this->kid, $test->id]));

    $page = Livewire::test(KidTestPage::class, ['kidProfile' => $this->kid, 'testId' => $test->id])
        ->call('newQuestion')->set('prompt', '50 l − 16 l = ?')->set('options.0', '34 l')->set('options.1', '66 l')
        ->call('saveQuestion')->assertHasErrors('question')
        ->set('answerIndex', 0)->call('saveQuestion')->assertHasNoErrors()->assertSet('formOpen', true)->assertSet('prompt', '')
        ->set('type', 'hinh_dung_sai')->set('prompt', "It's a kite.")->set('answerIndex', 1)->call('saveQuestion')->assertHasErrors('question')
        ->set('picture', '🐱')->call('saveQuestion')->assertHasNoErrors();
    $questions = $test->fresh()->questions;
    expect(array_column($questions, 'answer'))->toBe(['34 l', 'Sai']);

    $page->call('editQuestion', $questions[0]['id'])->assertSet('answerIndex', 0)->set('options.0', '34 lít')->call('saveQuestion')->assertSet('formOpen', false)
        ->call('removeQuestion', $questions[1]['id']);
    expect($test->fresh()->questions)->toHaveCount(1)->and($test->fresh()->questions[0]['answer'])->toBe('34 lít');
});

test('a pasted sheet waits for its answers before the kid sees it', function () {
    $test = app(SaveKidTest::class)->create($this->kid, 'Dán', KidTestSubject::Khac);
    $page = Livewire::test(KidTestPage::class, ['kidProfile' => $this->kid, 'testId' => $test->id])
        ->set('pasted', "1. Hỏi gì?\nA. Một\nB. Hai")->call('pasteAll')->assertHasNoErrors()->assertSee('Đã thêm 1 câu')->assertSee('Còn 1 câu chưa có đáp án đúng');
    expect(fn () => app(TakeKidTest::class)->start($test->fresh(), false))->toThrow(KidsActionException::class);

    $page->call('setAnswer', $test->fresh()->questions[0]['id'], 1)->assertDontSee('chưa có đáp án đúng');
    expect($test->fresh()->readyQuestions()[0]->answer)->toBe('Hai');
});

test('sample tests are added with one tap', function () {
    Livewire::test(KidTestsPage::class, ['kidProfile' => $this->kid])->call('addSample', 'tin_hoc_2_hk1')->assertRedirect()
        ->call('addSample', 'khong_co')->assertSee('Không có đề mẫu này');
    expect($this->kid->tests()->where('title', 'like', 'Tin học%')->sole()->questions)->toHaveCount(24);
});

test('a kid takes a test in the browser without receiving the answers', function () {
    $this->withCookie(ConfineToKidMode::COOKIE, $this->cookie);
    $this->get('/be/hoc')->assertOk()->assertSee('Đề ôn');
    $this->get('/be/de')->assertOk()->assertSee('Đề nhỏ')->assertSee('4 câu');
    $page = $this->get(route('kids.play.test', $this->test->id))->assertOk()->assertDontSee('Vì thế');
    expect($page->getContent())->not->toContain('nhãn 1');

    $attempt = KidTestAttempt::query()->sole();
    $url = route('kids.play.test.answer', $attempt->id);
    $this->postJson($url, ['index' => 1, 'answer' => 'đúng'])->assertUnprocessable();
    $this->postJson($url, ['index' => 0, 'answer' => 'lạ'])->assertUnprocessable();
    $this->postJson($url, ['index' => 0, 'answer' => 'sai 2'])->assertOk()->assertJson(['correct' => false, 'answer' => 'đúng', 'explain' => 'Vì thế', 'finished' => null]);
    // Gửi lại khi mất mạng, hoặc bấm Back để chọn lại: vẫn là câu trả lời đầu.
    $this->postJson($url, ['index' => 0, 'answer' => 'đúng'])->assertOk()->assertJson(['correct' => false]);
    $this->get(route('kids.play.test', $this->test->id))->assertOk();
    expect(KidTestAttempt::query()->count())->toBe(1);
});

test('a test gives a mark, stars once a day and opens the games', function () {
    expect(app(KidPlayTime::class)->status($this->kid)->canPlay())->toBeFalse()
        ->and(($this->take)(1))->toMatchArray(['correct' => 3, 'total' => 4, 'mark' => '7,5', 'stars' => 9])
        ->and(($this->take)())->toMatchArray(['mark' => '10', 'stars' => 0, 'balance' => 9])
        ->and(app(KidPlayTime::class)->status($this->kid)->canPlay())->toBeTrue();
});

test('missed questions are practised until none is left', function () {
    ($this->take)(2);
    expect(($this->take)(1, true))->toMatchArray(['total' => 2, 'correct' => 1, 'stars' => 0])
        ->and(($this->take)(0, true))->toMatchArray(['total' => 1, 'correct' => 1])
        ->and(fn () => ($this->take)(0, true))->toThrow(KidsActionException::class);

    $this->withCookie(ConfineToKidMode::COOKIE, $this->cookie)->get(route('kids.play.test', [$this->test->id, 'cau_sai' => 1]))->assertRedirect(route('kids.play.tests'));
});

test('changing the test later leaves the old result alone', function () {
    ($this->take)(1);
    app(SaveKidTest::class)->setAnswer($this->test, $this->test->questions[0]['id'], 1);
    app(SaveKidTest::class)->removeQuestion($this->test, $this->test->questions[1]['id']);

    expect(KidTestAttempt::query()->sole()->missed())->toHaveCount(1);
    Livewire::test(KidTestPage::class, ['kidProfile' => $this->kid, 'testId' => $this->test->id])->assertSee('7,5 điểm')->assertSee('Con chọn: sai 1');
    Livewire::test(KidTestsPage::class, ['kidProfile' => $this->kid])->assertSee('Hay sai nhất')->assertSee('sai 1/1 câu');
    expect(app(WeeklyKidReport::class)->for($this->kid, CarbonImmutable::today())['tests'] ?? null)->toBe(['Đề nhỏ: 7,5 điểm']);
});

test('tests belong to one kid of one account', function () {
    $sibling = KidProfile::factory()->for($this->user)->create();
    $this->get(route('kids.test', [$sibling, $this->test->id]))->assertNotFound();

    $attempt = app(TakeKidTest::class)->start($this->test, false);
    $this->withCookie(ConfineToKidMode::COOKIE, "{$this->user->id}|{$sibling->id}");
    $this->postJson(route('kids.play.test.answer', $attempt->id), ['index' => 0, 'answer' => 'đúng'])->assertNotFound();
});

test('another account cannot open a test', function () {
    $this->actingAs(User::factory()->create())->get(route('kids.test', [$this->kid, $this->test->id]))->assertNotFound();
});

test('tests and results survive a backup, a tampered file does not', function () {
    ($this->take)(1);
    $export = fn (): array => json_decode((string) json_encode(app(UserBackup::class)->export($this->user)), true);
    $backup = $export();
    app(RestoreBackup::class)->handle($this->user, $backup);

    expect($export()['kids'])->toEqual($backup['kids'])->and(KidTestAttempt::query()->sole()->correct)->toBe(3);

    $backup['kids'][0]['tests'][0]['questions'][0]['answer'] = 'lạ';
    expect(fn () => app(RestoreBackup::class)->handle($this->user, $backup))->toThrow(RuntimeException::class, 'câu hỏi trong đề');
    expect(KidTest::query()->count())->toBe(1);
});
