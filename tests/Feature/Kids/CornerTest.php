<?php

declare(strict_types=1);

use App\Actions\Kids\CareForPet;
use App\Enums\Kids\KidSkill;
use App\Exceptions\KidsActionException;
use App\Http\Middleware\Kids\ConfineToKidMode;
use App\Livewire\Kids\KidShelfPage;
use App\Livewire\Kids\KidSkillsPage;
use App\Livewire\Kids\Play\DiaryPage;
use App\Livewire\Kids\Play\PetPage;
use App\Livewire\Kids\Play\ShelfPage;
use App\Livewire\Kids\Play\StoryPage;
use App\Models\Kids\KidDrawing;
use App\Models\Kids\KidProfile;
use App\Models\User;
use App\Queries\Kids\WeeklyKidReport;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Livewire;

/*
 * Trò chơi mới, thú nuôi, tủ sách, nhật ký vẽ (document/11-goc-cua-con.md mục 11).
 */

beforeEach(function () {
    $this->travelTo('2026-12-28 09:00:00');
    $this->withCredentials();
    $this->actingAs($this->user = User::factory()->create());
    $this->kid = KidProfile::factory()->for($this->user)->create();
    $this->cookies = [ConfineToKidMode::COOKIE => "{$this->user->id}|{$this->kid->id}"];
    $this->drawing = ['key' => 'abc123', 'mood' => 'vui', 'strokes' => [[1, 18, 10, 10, 50, 60], ['s', 0, 500, 350]]];
});

test('the new pages open in kid mode only', function (string $route) {
    $url = route($route, $route === 'kids.play.story' ? 'hat_dau' : []);

    $this->withCookies($this->cookies)->get($url)->assertOk();
    $this->flushSession();
    $this->actingAs($this->user);
    $this->defaultCookies = [];
    $this->get($url)->assertRedirect();
})->with(['kids.play.games', 'kids.play.sudoku', 'kids.play.puzzle', 'kids.play.pet', 'kids.play.shelf', 'kids.play.story', 'kids.play.diary', 'kids.play.draw']);

test('all games share the lesson gate and the minutes', function () {
    $this->withCookies($this->cookies);
    $url = route('kids.play.game.start');
    $this->postJson($url, ['game' => 'sudoku', 'blanks' => 5])->assertUnprocessable()->assertJson(['message' => 'Làm xong 1 bài để chơi nhé!']);
    $this->get(route('kids.play.games'))->assertSee('Làm xong 1 bài để chơi nhé')->assertDontSee('Ghép hình');

    finishKidLesson($this->kid);

    $this->get(route('kids.play.games'))->assertSee('Ghép hình')->assertSee('15 phút');
    $this->postJson($url, ['game' => 'sudoku', 'blanks' => 7])->assertOk()->assertJsonCount(16, 'puzzle')->assertJson(['remaining' => 900]);
    $this->postJson($url, ['game' => 'ghep_hinh', 'pieces' => 9])->assertOk()->assertJsonCount(9, 'order');
    $this->postJson($url, ['game' => 'sudoku', 'blanks' => 16])->assertJsonValidationErrors('blanks');
    $this->postJson($url, ['game' => 'ghep_hinh'])->assertJsonValidationErrors('pieces');
    $this->postJson($url, ['game' => 'co_vua'])->assertJsonValidationErrors('game');
});

test('a pet hatches and eats one meal per finished lesson', function () {
    Livewire::withCookies($this->cookies)->test(PetPage::class)
        ->set('species', 'rong')->call('adopt')->assertSee('Con chọn lại bạn thú và tên nhé')
        ->set('name', 'Mochi')->call('adopt')->assertSee('còn ngủ trong trứng')->assertSee('Đi học nào')
        ->call('feed')->assertSee('Hết đồ ăn rồi');

    finishKidLesson($this->kid);

    Livewire::withCookies($this->cookies)->test(PetPage::class)
        ->assertSee('Cho ăn (còn 1)')->call('feed')->assertSee('Mochi vừa lớn thêm!')->assertSee('🐲')->assertDontSee('Cho ăn (còn')
        ->set('species', 'meo')->set('name', 'Na')->call('adopt');

    expect($this->kid->pet()->sole()->only('species', 'name', 'meals'))->toBe(['species' => 'rong', 'name' => 'Mochi', 'meals' => 1])
        ->and($this->kid->starBalance())->toBe(12);
});

test('lessons from before the adoption day give no food', function () {
    finishKidLesson($this->kid);
    $this->travelTo('2026-12-29 09:00:00');
    $care = app(CareForPet::class);
    $care->adopt($this->kid, 'meo', 'Na');

    expect(fn () => $care->feed($this->kid))->toThrow(KidsActionException::class);
});

test('a kid finishes a story and a paper book', function () {
    Livewire::test(KidShelfPage::class, ['kidProfile' => $this->kid])
        ->set('bookTitle', '  ')->call('addBook')->assertHasErrors('bookTitle')
        ->set('bookTitle', ' Dế Mèn ')->call('addBook')->assertHasNoErrors()->assertSee('Dế Mèn')->assertSee('Chưa đọc xong');
    $book = $this->kid->books()->sole();

    Livewire::withCookies($this->cookies)->test(StoryPage::class, ['story' => 'hat_dau'])->assertSee('Hạt Đậu nằm ngủ')
        ->call('finish', 'xau')->assertNoRedirect()
        ->call('finish', 'hay')->assertRedirect(route('kids.play.shelf'))
        ->call('finish', 'rat_thich');
    Livewire::withCookies($this->cookies)->test(ShelfPage::class)->assertSee('Đã đọc 😍')
        ->call('choose', $book->id)->call('markRead', 'hay')->assertSee('✓ 28/12 🙂');

    expect($this->kid->books()->count())->toBe(2)->and($book->fresh()->read_on->toDateString())->toBe('2026-12-28');
    $this->withCookies($this->cookies)->get('/be/tu-sach/khong_co')->assertNotFound();
});

test('a drawing is saved once and shown to both sides', function () {
    $this->withCookies($this->cookies);
    $url = route('kids.play.diary.store');
    $first = $this->postJson($url, $this->drawing)->assertOk()->json('id');
    $this->postJson($url, $this->drawing)->assertOk()->assertJson(['id' => $first]);
    $this->postJson($url, ['key' => 'b', 'strokes' => [['x', 1, 2, 3]]] + $this->drawing)->assertUnprocessable();
    $this->postJson($url, ['key' => 'c', 'mood' => 'x'] + $this->drawing)->assertUnprocessable();

    expect($this->kid->drawings()->count())->toBe(1);
    Livewire::test(KidShelfPage::class, ['kidProfile' => $this->kid])->assertSeeHtml('d="M10 10 50 60"')->assertSee('⭐');
    Livewire::withCookies($this->cookies)->test(DiaryPage::class)->assertSeeHtml('d="M10 10 50 60"')
        ->call('askDelete', $first)->call('delete')->assertSee('Hôm nay có gì vui?');
    expect($this->kid->drawings()->count())->toBe(0);
});

test('the diary stops at its limit', function () {
    foreach (range(1, KidDrawing::MAX_PER_KID) as $number) {
        $this->kid->drawings()->create(['client_key' => "k{$number}", 'drawn_on' => '2026-12-28', 'mood' => 'vui', 'strokes' => [[0, 8, 1, 1]]]);
    }

    $this->withCookies($this->cookies)->postJson(route('kids.play.diary.store'), $this->drawing)->assertUnprocessable();
    $this->get(route('kids.play.draw'))->assertOk()->assertSee('Nhật ký đầy rồi');
});

test('a sibling profile cannot reach the books and drawings', function () {
    $sibling = KidProfile::factory()->for($this->user)->create();
    $drawing = $sibling->drawings()->create(['client_key' => 'k', 'drawn_on' => '2026-12-28', 'mood' => 'vui', 'strokes' => [[0, 8, 1, 1]]]);
    $book = $sibling->books()->create(['title' => 'Sách của em']);

    expect(fn () => Livewire::withCookies($this->cookies)->test(DiaryPage::class)->call('askDelete', $drawing->id)->call('delete'))->toThrow(ModelNotFoundException::class)
        ->and(fn () => Livewire::withCookies($this->cookies)->test(ShelfPage::class)->call('choose', $book->id)->call('markRead', 'hay'))->toThrow(ModelNotFoundException::class);
});

test('parents preview English words and the kid practises them', function () {
    Livewire::test(KidSkillsPage::class, ['kidProfile' => $this->kid])->call('togglePreview', 'en_con_vat')->assertSee('🐱 cat: con mèo')->call('toggle', KidSkill::ConVat->value);

    $this->withCookies($this->cookies)->get('/be/hoc')->assertOk()->assertSeeInOrder(['Toán', 'Tiếng Anh']);
    $this->get('/be/hoc/tieng_anh')->assertOk()->assertSee('Học Tiếng Anh');
});

test('the weekly report mentions books and drawings', function () {
    $this->kid->books()->create(['title' => 'Dế Mèn', 'read_on' => '2026-12-30']);
    $this->kid->books()->create(['title' => 'Chưa đọc']);
    $this->kid->drawings()->create(['client_key' => 'k', 'drawn_on' => '2027-01-03', 'mood' => 'vui', 'strokes' => [[0, 8, 1, 1]]]);

    $report = app(WeeklyKidReport::class)->for($this->kid, CarbonImmutable::parse('2027-01-03'));

    expect($report['books'])->toBe(['Dế Mèn'])->and($report['drawings'])->toBe(1);
});

test('parents see examples of every maths, Vietnamese and English skill', function (KidSkill $skill) {
    $preview = Livewire::test(KidSkillsPage::class, ['kidProfile' => $this->kid])->call('togglePreview', $skill->value)->assertOk()->viewData('preview');

    expect(count($preview))->toBeGreaterThanOrEqual(12)->and($preview)->each->not->toBeEmpty();
})->with(KidSkill::cases());

test('a kid practises a lesson of the new maths topics', function () {
    $this->kid->skills()->update(['enabled' => false]);
    foreach ([KidSkill::HinhHoc, KidSkill::Lich, KidSkill::TienViet] as $skill) {
        $this->kid->skills()->updateOrCreate(['skill' => $skill], ['enabled' => true]);
    }

    $this->withCookies($this->cookies)->get('/be/hoc/toan')->assertOk()->assertSee('Học Toán');
    $session = $this->kid->practiceSessions()->sole();

    foreach ($session->questions as $row) {
        $this->withCookies($this->cookies)->postJson(route('kids.play.answer', $session), ['position' => $row->position, 'attempt' => 1, 'answer' => $row->question()->answer])
            ->assertOk()->assertJson(['status' => 'correct']);
    }

    expect($session->fresh()->first_try_correct)->toBe(10);
});

test('every story opens with its reading questions, and the shelf groups them by topic', function () {
    $this->withCookies($this->cookies)->get(route('kids.play.shelf'))->assertOk()->assertSee(['Khám phá', 'Bài học hay', 'Giọt Nước đi du lịch']);
    $this->get(route('kids.play.story', 'giot_nuoc'))->assertOk()->assertSee('Con nhớ truyện không?');
});
