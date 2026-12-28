<?php

declare(strict_types=1);

use App\Actions\Kids\DecideRewardRequest;
use App\Actions\Kids\GiveStars;
use App\Actions\Kids\RequestReward;
use App\Actions\Kids\TrackPlayTime;
use App\Enums\Kids\KidRequestStatus;
use App\Exceptions\KidsActionException;
use App\Models\Kids\KidProfile;
use App\Models\Kids\KidReward;
use App\Models\User;
use App\Queries\Kids\KidPlayTime;
use Illuminate\Support\Facades\DB;

/*
 * Đổi quà, tặng sao và giờ chơi (document/11-goc-cua-con.md K11–K13).
 */

beforeEach(function () {
    $this->travelTo('2026-12-28 09:00:00');
    $this->actingAs($this->user = User::factory()->create());
});

test('a reward costing more than the balance is refused', function () {
    $kid = KidProfile::factory()->for($this->user)->withStars(25)->create();
    $reward = KidReward::factory()->for($kid, 'profile')->create(['cost' => 30]);

    expect(fn () => app(RequestReward::class)->handle($kid, $reward->id, 'a'))->toThrow(KidsActionException::class, 'Còn thiếu 5 sao');
    expect($kid->starBalance())->toBe(25)->and($kid->rewardRequests()->count())->toBe(0);
});

test('postponing a request returns every star, once', function () {
    $kid = KidProfile::factory()->for($this->user)->withStars(50)->create();
    $reward = KidReward::factory()->for($kid, 'profile')->create(['cost' => 30]);

    app(RequestReward::class)->handle($kid, $reward->id, 'a');
    app(RequestReward::class)->handle($kid, $reward->id, 'a');
    expect($kid->starBalance())->toBe(20);

    $request = $kid->rewardRequests()->sole();
    DB::enableQueryLog();
    app(DecideRewardRequest::class)->handle($request, false);
    expect(DB::getQueryLog()[0]['query'])->toContain('for update');

    app(DecideRewardRequest::class)->handle($request, false);
    app(DecideRewardRequest::class)->handle($request, true);

    expect($kid->starBalance())->toBe(50)->and($request->fresh()->status)->toBe(KidRequestStatus::DeSau);
});

test('a granted request keeps the title and price from when it was made', function () {
    $kid = KidProfile::factory()->for($this->user)->withStars(50)->create();
    $reward = KidReward::factory()->for($kid, 'profile')->create(['cost' => 30]);
    app(RequestReward::class)->handle($kid, $reward->id, 'a');
    $reward->update(['title' => 'Xem phim', 'cost' => 45]);

    app(DecideRewardRequest::class)->handle($kid->rewardRequests()->sole(), true);

    expect($kid->rewardRequests()->sole()->only('title', 'cost', 'status'))->toBe(['title' => 'Xem TV 20 phút', 'cost' => 30, 'status' => KidRequestStatus::DaTrao])
        ->and($kid->starBalance())->toBe(20);
});

test('a hidden reward or one of another kid cannot be requested', function () {
    $kid = KidProfile::factory()->for($this->user)->withStars(50)->create();
    $hidden = KidReward::factory()->for($kid, 'profile')->create(['hidden_at' => now()]);
    $sibling = KidReward::factory()->for(KidProfile::factory()->for($this->user)->create(), 'profile')->create();

    foreach ([$hidden, $sibling] as $reward) {
        expect(fn () => app(RequestReward::class)->handle($kid, $reward->id, 'a'))->toThrow(KidsActionException::class, 'không còn nữa');
    }
});

test('the same gift is recorded once', function () {
    $kid = KidProfile::factory()->for($this->user)->create();

    app(GiveStars::class)->handle($kid, 5, 'Tự soạn cặp', 'token');
    app(GiveStars::class)->handle($kid, 5, 'Tự soạn cặp', 'token');

    expect($kid->starBalance())->toBe(5);
});

test('games open only after a lesson and close when the minutes are used', function () {
    $kid = KidProfile::factory()->for($this->user)->create(['play_minutes_per_day' => 1]);
    $track = app(TrackPlayTime::class);
    expect(fn () => $track->start($kid))->toThrow(KidsActionException::class, 'Làm xong 1 bài');

    finishKidLesson($kid);
    $track->start($kid);
    $this->travel(15)->seconds();
    expect($track->ping($kid))->toBe(45);

    // Máy ngủ một tiếng rồi mở lại: chỉ tính 15 giây.
    $this->travel(1)->hours();
    expect($track->ping($kid))->toBe(30);

    // Gửi dồn dập không làm giờ trôi nhanh hơn.
    expect($track->ping($kid))->toBe(30);

    foreach (range(1, 2) as $ping) {
        $this->travel(15)->seconds();
        $track->ping($kid);
    }

    expect(app(KidPlayTime::class)->status($kid)->canPlay())->toBeFalse();
    expect(fn () => $track->start($kid))->toThrow(KidsActionException::class, 'đủ giờ');

    $this->travelTo('2026-12-29 09:00:00');
    expect(fn () => $track->start($kid))->toThrow(KidsActionException::class, 'Làm xong 1 bài');
});
