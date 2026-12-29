<?php

declare(strict_types=1);

use App\Enums\Kids\KidSkill;
use App\Http\Middleware\Kids\ConfineToKidMode;
use App\Livewire\Kids\KidForm;
use App\Livewire\Kids\KidResultsPage;
use App\Livewire\Kids\KidRewardsPage;
use App\Livewire\Kids\KidShow;
use App\Livewire\Kids\KidSkillsPage;
use App\Livewire\Kids\Play\RewardShop;
use App\Models\Kids\KidProfile;
use App\Models\Kids\KidReward;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;

/*
 * Màn hình bố mẹ và màn hình của con (document/11-goc-cua-con.md mục 3).
 */

beforeEach(function () {
    $this->travelTo('2026-12-28 09:00:00');
    $this->withCredentials();
    $this->actingAs($this->user = User::factory()->create());
});

/**
 * @return array<string, string>
 */
function kidCookie(KidProfile $kid): array
{
    return [ConfineToKidMode::COOKIE => "{$kid->user_id}|{$kid->id}"];
}

test('both roles start from an empty page and go through the three steps', function (User $user) {
    $this->actingAs($user)->get(route('kids.index'))->assertOk()->assertSee('Tạo góc riêng cho con');

    Livewire::test(KidForm::class)->set('nickname', ' Bé Na ')->set('avatar', 'tho')->call('save')->assertHasNoErrors();
    $kid = KidProfile::query()->sole();

    expect($kid->nickname)->toBe('Bé Na')->and($kid->enabledSkills())->toBe([KidSkill::CongTru20, KidSkill::CongTru100]);
    $this->get(route('kids.skills', [$kid, 'buoc' => 2]))->assertOk()->assertSee('Các bước thiết lập')->assertSee('Tiếp tục');
    $this->get(route('kids.rewards', [$kid, 'buoc' => 3]))->assertOk()->assertSee('Xong, về trang của Bé Na');
    $this->get(route('kids.index'))->assertRedirect(route('kids.show', $kid));
    $this->get(route('kids.show', $kid))->assertOk()->assertSee('Đưa máy cho con')->assertSee('Chưa học');
})->with([
    'member' => fn () => User::factory()->create(),
    'host' => fn () => User::factory()->host()->create(),
]);

test('a profile is validated', function (string $field, mixed $value, string $error) {
    Livewire::test(KidForm::class)->set('nickname', 'Bé Na')->set($field, $value)->call('save')->assertHasErrors($error);
    expect(KidProfile::query()->count())->toBe(0);
})->with([
    ['nickname', '  ', 'nickname'],
    ['nickname', str_repeat('a', 31), 'nickname'],
    ['avatar', 'rong', 'avatar'],
    ['grade', 6, 'grade'],
    ['playMinutes', 61, 'play_minutes_per_day'],
]);

test('an account holds at most five profiles', function () {
    KidProfile::factory()->count(5)->for($this->user)->create();

    Livewire::test(KidForm::class)->set('nickname', 'Bé Sáu')->call('save')->assertSee('tối đa 5 hồ sơ');
    expect(KidProfile::query()->count())->toBe(5);
});

test('deleting a profile needs its name', function () {
    $kid = KidProfile::factory()->for($this->user)->withStars(5)->create();

    Livewire::test(KidForm::class, ['kidProfile' => $kid])
        ->set('typedName', 'Na')->call('delete')->assertHasErrors('typedName')
        ->set('typedName', 'bé na')->call('delete')->assertRedirect(route('kids.index'));

    expect(KidProfile::query()->count())->toBe(0);
    $this->assertDatabaseEmpty('kid_star_entries');
});

test('another account cannot open or change a profile', function () {
    // Đăng xuất lúc tạo: OwnedByUser luôn gán dòng mới cho người đang đăng nhập.
    Auth::logout();
    $kid = KidProfile::factory()->for(User::factory())->create();
    $reward = KidReward::factory()->for($kid, 'profile')->create();
    $this->actingAs($this->user);

    foreach (['show', 'edit', 'skills', 'results', 'rewards', 'school', 'shelf', 'tests'] as $route) {
        $this->get(route("kids.{$route}", $kid))->assertNotFound();
    }

    $own = KidProfile::factory()->for($this->user)->create();
    expect(fn () => Livewire::test(KidRewardsPage::class, ['kidProfile' => $own])->call('toggle', $reward->id))->toThrow(ModelNotFoundException::class);
    // Cookie chỉ chứa id của mình nhưng trỏ tới bé của người khác.
    $this->withCookie(ConfineToKidMode::COOKIE, "{$this->user->id}|{$kid->id}")->get('/be')->assertRedirect(route('kids.play.exit'));
});

test('a kid answers through the browser endpoint without seeing the answers', function () {
    $kid = KidProfile::factory()->for($this->user)->create();
    $this->withCookies(kidCookie($kid))->get(route('kids.play.practice', 'toan'))->assertOk();
    $session = $kid->practiceSessions()->sole();
    $url = route('kids.play.answer', $session->id);

    $this->postJson($url, ['position' => 1, 'attempt' => 1, 'answer' => '9999'])->assertOk()->assertJson(['status' => 'retry', 'solution' => null, 'finished' => null]);
    $this->postJson($url, ['position' => 1, 'attempt' => 2, 'answer' => '9999'])->assertOk()->assertJson(['status' => 'reveal', 'solution' => $session->questions()->first()->question()->solution]);
    $this->postJson($url, ['position' => 5, 'attempt' => 1, 'answer' => '1'])->assertUnprocessable()->assertJson(['message' => 'Con làm câu trước đã nhé.']);
    $this->postJson($url, ['position' => 11, 'attempt' => 3, 'answer' => ''])->assertUnprocessable()->assertJsonValidationErrors(['position', 'attempt', 'answer']);

    $sibling = KidProfile::factory()->for($this->user)->create();
    $this->withCookies(kidCookie($sibling))->postJson($url, ['position' => 2, 'attempt' => 1, 'answer' => '1'])->assertNotFound();
});

test('a game starts after a lesson with the chosen cards', function () {
    $kid = KidProfile::factory()->for($this->user)->create();
    $this->withCookies(kidCookie($kid));
    $this->get('/be')->assertSee('Làm xong 1 bài để chơi nhé');
    $this->postJson(route('kids.play.game.start'), ['game' => 'lat_the', 'pairs' => 6, 'mode' => 'hinh'])->assertUnprocessable();

    finishKidLesson($kid);

    $this->get('/be')->assertSee('Còn 15 phút');
    $this->postJson(route('kids.play.game.start'), ['game' => 'lat_the', 'pairs' => 8, 'mode' => 'phep_tinh'])->assertOk()->assertJsonCount(16, 'cards')->assertJson(['remaining' => 900]);
    $this->postJson(route('kids.play.game.start'), ['game' => 'lat_the', 'pairs' => 7, 'mode' => 'hinh'])->assertJsonValidationErrors('pairs');
});

test('a kid swaps stars for a reward and the parent sees it', function () {
    $kid = KidProfile::factory()->for($this->user)->withStars(50)->create();
    $reward = KidReward::factory()->for($kid, 'profile')->create(['cost' => 30]);
    KidReward::factory()->for($kid, 'profile')->create(['title' => 'Đi công viên', 'cost' => 80]);

    Livewire::withCookies(kidCookie($kid))->test(RewardShop::class)
        ->assertSee('Còn thiếu 30 sao')
        ->call('confirm')->assertSet('message', null)
        ->call('choose', $reward->id)->assertSee('Con sẽ còn lại 20 sao')
        ->call('confirm')->assertSee('Đang chờ bố mẹ trao')
        ->call('confirm');

    expect($kid->starBalance())->toBe(20);

    $this->get(route('kids.show', $kid))->assertSee('1 yêu cầu đổi quà đang chờ')->assertSee('Bé Na muốn đổi quà');
    Livewire::test(KidShow::class, ['kidProfile' => $kid])->call('decide', $kid->rewardRequests()->sole()->id, false)->assertDontSee('muốn đổi quà')->assertDispatched('kids-changed');
    expect($kid->starBalance())->toBe(50);
});

test('parents manage skills, rewards and gifts', function () {
    $kid = KidProfile::factory()->for($this->user)->create();

    Livewire::test(KidSkillsPage::class, ['kidProfile' => $kid])
        ->call('toggle', 'nhan')->assertSet('actionError', null)
        ->call('toggle', 'cong_tru_20')->call('toggle', 'cong_tru_100')->call('toggle', 'nhan')->assertSee('Cần bật ít nhất một dạng');
    expect($kid->fresh()->enabledSkills())->toBe([KidSkill::Nhan]);

    Livewire::test(KidRewardsPage::class, ['kidProfile' => $kid])
        ->call('addSuggestion', 0)->call('addSuggestion', 0)
        ->call('create')->set('title', 'Ăn kem')->set('cost', '0')->call('save')->assertHasErrors('cost')
        ->set('cost', '20')->set('icon', 'kem')->call('save')->assertHasNoErrors()->assertSet('showForm', false)
        ->set('giftAmount', '51')->set('giftReason', 'Ngoan')->call('give')->assertHasErrors('giftAmount')
        ->set('giftAmount', '5')->call('give')->assertHasNoErrors()->assertSee('Bố mẹ tặng: Ngoan');

    expect($kid->rewards()->pluck('title')->sort()->values()->all())->toBe(['Xem TV 20 phút', 'Ăn kem'])->and($kid->starBalance())->toBe(5);
});

test('results show accuracy, missed questions and each lesson', function () {
    $kid = KidProfile::factory()->for($this->user)->withSkills(KidSkill::Nhan)->create();
    Livewire::test(KidResultsPage::class, ['kidProfile' => $kid])->assertSee('Chưa có kết quả');

    finishKidLesson($kid, 2);

    Livewire::test(KidResultsPage::class, ['kidProfile' => $kid])
        ->assertSee('80%')->assertSee('(8/10)')->assertSee('sai 1 lần')->assertSee('Đúng ngay 8/10')->assertSee('Con trả lời: 9999');
});
