<?php

declare(strict_types=1);

use App\Actions\Backup\RestoreBackup;
use App\Actions\Kids\CareForPet;
use App\Actions\Kids\RequestReward;
use App\Actions\Kids\TrackPlayTime;
use App\Exceptions\HuiActionException;
use App\Models\Kids\KidProfile;
use App\Models\Kids\KidReward;
use App\Models\User;
use App\Queries\UserBackup;

/*
 * Sao lưu / khôi phục và xóa tài khoản với Góc của con (document/11-goc-cua-con.md K16).
 */

beforeEach(function () {
    $this->travelTo('2026-12-28 09:00:00');
    $this->actingAs($this->alice = User::factory()->create());
    $this->kid = KidProfile::factory()->for($this->alice)->withStars(50)->create();
    KidReward::factory()->for($this->kid, 'profile')->create();
    finishKidLesson($this->kid, 2);
    app(RequestReward::class)->handle($this->kid, $this->kid->rewards()->sole()->id, 'a');
    app(TrackPlayTime::class)->start($this->kid);
    $this->kid->forceFill(['weekly_report' => false, 'school_break_until' => '2027-02-10'])->save();
    $this->kid->timetableDays()->create(['weekday' => 2, 'morning' => ['Toán'], 'afternoon' => [], 'bring' => 'Màu vẽ']);
    $this->kid->homework()->create(['title' => 'Tập đọc', 'due_on' => '2026-12-29']);
    $this->kid->teacherNotes()->create(['noted_on' => '2026-12-28', 'kind' => 'khen', 'content' => 'Viết đẹp']);
    app(CareForPet::class)->adopt($this->kid, 'meo', 'Na');
    app(CareForPet::class)->feed($this->kid);
    $this->kid->books()->create(['title' => 'Dế Mèn']);
    $this->kid->books()->create(['title' => 'Đất rừng']);
    $this->kid->books()->create(['title' => 'Hạt đậu ngủ quên', 'story_key' => 'hat_dau', 'read_on' => '2026-12-28', 'feeling' => 'hay']);
    $this->kid->drawings()->create(['client_key' => 'k', 'drawn_on' => '2026-12-28', 'mood' => 'vui', 'strokes' => [[0, 8, 1, 1], ['s', 0, 5, 5]]]);
    $this->backup = fn (User $user): array => json_decode((string) json_encode(app(UserBackup::class)->export($user)), true);
});

test('a backup carries every kid record into another account', function () {
    $backup = ($this->backup)($this->alice);
    expect($backup['kids'][0]['sessions'][0]['questions'])->toHaveCount(10)->and($backup['kids'][0]['reviews'])->toHaveCount(2);

    $this->actingAs($bob = User::factory()->create());
    KidProfile::factory()->for($bob)->create(['nickname' => 'Bé cũ']);
    $stats = app(RestoreBackup::class)->handle($bob, $backup);
    $kid = KidProfile::query()->sole();

    expect($stats['kids'])->toBe(1)
        ->and(($this->backup)($bob)['kids'])->toBe($backup['kids'])
        ->and($kid->starBalance())->toBe(50 + 10 - 30)
        ->and($kid->practiceSessions()->sole()->first_try_correct)->toBe(8);
});

test('restoring an older file without kids leaves the profiles alone', function () {
    $backup = ($this->backup)($this->alice);
    unset($backup['kids']);

    app(RestoreBackup::class)->handle($this->alice, $backup);

    expect(KidProfile::query()->sole()->id)->toBe($this->kid->id);
});

test('a file from before the school features can still be restored', function () {
    $backup = ($this->backup)($this->alice);
    $backup['kids'][0] = array_diff_key($backup['kids'][0], array_flip(['evening_reminder', 'weekly_report', 'school_break_until', 'timetable', 'homework', 'teacher_notes', 'pet', 'books', 'drawings']));

    app(RestoreBackup::class)->handle($this->alice, $backup);

    expect(KidProfile::query()->sole()->weekly_report)->toBeTrue()->and(KidProfile::query()->sole()->homework()->count())->toBe(0);
});

test('a backup with broken kid data is rejected before anything is deleted', function (Closure $break) {
    $backup = ($this->backup)($this->alice);
    $break($backup['kids'][0]);

    expect(fn () => app(RestoreBackup::class)->handle($this->alice, $backup))->toThrow(HuiActionException::class, 'File sao lưu không hợp lệ');
    expect(KidProfile::query()->sole()->id)->toBe($this->kid->id);
})->with([
    'unknown question' => [function (array &$kid) {
        $kid['sessions'][0]['questions'][0][1] = 'pow:2:3';
    }],
    'question that is not a list' => [function (array &$kid) {
        $kid['sessions'][0]['questions'][0] = 'x';
    }],
    'session that is not a list' => [function (array &$kid) {
        $kid['sessions'][0] = 'x';
    }],
    'negative balance' => [function (array &$kid) {
        $kid['stars'][0]['amount'] = -500;
    }],
    'repeated star row' => [function (array &$kid) {
        $kid['stars'][] = $kid['stars'][0];
    }],
    'review stage' => [function (array &$kid) {
        $kid['reviews'][0]['stage'] = 4;
    }],
    'drawing with a script' => [function (array &$kid) {
        $kid['drawings'][0]['strokes'] = [['"><script>', 8, 1, 1]];
    }],
    'unknown pet' => [function (array &$kid) {
        $kid['pet']['species'] = 'ma';
    }],
    'unknown story' => [function (array &$kid) {
        $kid['books'][0]['story_key'] = 'khong_co';
    }],
    'no skill on' => [function (array &$kid) {
        $kid['skills'] = [];
    }],
    'too long name' => [function (array &$kid) {
        $kid['nickname'] = str_repeat('a', 31);
    }],
]);

test('deleting the account deletes everything about the kids', function () {
    $this->alice->delete();

    foreach (['kid_pets', 'kid_books', 'kid_drawings', 'kid_timetable_days', 'kid_homework', 'kid_teacher_notes', 'kid_profiles', 'kid_skills', 'kid_practice_sessions', 'kid_practice_questions', 'kid_review_items', 'kid_star_entries', 'kid_rewards', 'kid_reward_requests', 'kid_play_days'] as $table) {
        $this->assertDatabaseEmpty($table);
    }
});
