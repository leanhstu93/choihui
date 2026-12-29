<?php

declare(strict_types=1);

use App\Http\Middleware\EnsurePinUnlocked;
use App\Http\Middleware\Kids\ConfineToKidMode;
use App\Livewire\Kids\KidShow;
use App\Livewire\Kids\Play\ExitPage;
use App\Livewire\Kids\Play\HomePage;
use App\Livewire\Tasks\TaskBoard;
use App\Models\Kids\KidProfile;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;

/*
 * Chế độ trẻ em (document/11-goc-cua-con.md K4–K6, mục 6, BE-21).
 */

beforeEach(function () {
    $this->withCredentials();
    $this->user = User::factory()->create(['pin_hash' => '2468']);
    $this->kid = KidProfile::factory()->for($this->user)->create();
    $this->cookie = "{$this->user->id}|{$this->kid->id}";
    $this->actingAs($this->user);
});

/**
 * Gửi lại một component Livewire như trình duyệt làm, qua đủ middleware.
 */
function livewireUpdate(mixed $test, string $snapshot): mixed
{
    return $test->withHeader('X-Livewire', '')->postJson('/livewire/update', [
        '_token' => csrf_token(),
        'components' => [['snapshot' => $snapshot, 'updates' => [], 'calls' => []]],
    ]);
}

test('handing the device over needs a PIN first', function () {
    $this->user->forceFill(['pin_hash' => null])->save();

    Livewire::test(KidShow::class, ['kidProfile' => $this->kid])->call('handOver')->assertRedirect(route('settings'));

    expect(Auth::user()->pin_hash)->toBeNull()->and(cookie()->hasQueued(ConfineToKidMode::COOKIE))->toBeFalse();
});

test('handing the device over sets the mode and locks the PIN', function () {
    EnsurePinUnlocked::markUnlocked();

    Livewire::test(KidShow::class, ['kidProfile' => $this->kid])->call('handOver')->assertRedirect(route('kids.play.home'));

    expect(cookie()->queued(ConfineToKidMode::COOKIE)->getValue())->toBe($this->cookie)
        ->and(session()->has(EnsurePinUnlocked::SESSION_UNLOCKED_AT))->toBeFalse();
});

test('every other page leads back to the kid page', function (string $path) {
    $this->withCookie(ConfineToKidMode::COOKIE, $this->cookie)->get($path)->assertRedirect(route('kids.play.home'));
})->with(['/', '/gui-file', '/lich-am', '/chinh-sach', '/unlock', '/settings', '/tong-tai-san', '/viec-can-lam', '/goc-cua-con', '/quan-tri', '/login', '/register', '/profile', '/confirm-password']);

test('the kid pages stay open without a PIN prompt', function (string $route) {
    $this->withCookie(ConfineToKidMode::COOKIE, $this->cookie)->get(route($route, $route === 'kids.play.practice' ? 'toan' : []))->assertOk();
})->with(['kids.play.home', 'kids.play.practice', 'kids.play.school', 'kids.play.game', 'kids.play.rewards', 'kids.play.exit']);

test('other requests than page loads are refused', function () {
    $this->withCookie(ConfineToKidMode::COOKIE, $this->cookie);

    $this->post('/gui-file/chia-se')->assertForbidden();
    $this->getJson('/lich/2026.json')->assertForbidden();
});

test('Livewire works for kid components and is refused for the others', function () {
    $kidSnapshot = json_encode(Livewire::withCookies([ConfineToKidMode::COOKIE => $this->cookie])->test(HomePage::class)->snapshot);
    $taskSnapshot = json_encode(Livewire::test(TaskBoard::class)->snapshot);
    $this->withCookie(ConfineToKidMode::COOKIE, $this->cookie);

    livewireUpdate($this, $taskSnapshot)->assertForbidden();
    expect(livewireUpdate($this, $kidSnapshot)->status())->not->toBe(403);
});

test('when the session is gone only the login pages open', function () {
    Auth::logout();
    $this->withCookie(ConfineToKidMode::COOKIE, $this->cookie);

    $this->get('/gui-file')->assertRedirect(route('login'));
    $this->get('/register')->assertRedirect(route('login'));
    $this->get('/be')->assertRedirect(route('login'));
    $this->get('/login')->assertOk();
    $this->get('/forgot-password')->assertOk();
});

test('the right PIN leaves kid mode and opens the parent page', function () {
    Livewire::withCookies([ConfineToKidMode::COOKIE => $this->cookie])->test(ExitPage::class)
        ->set('secret', '1111')->call('unlock')->assertHasErrors('secret')
        ->set('secret', '2468')->call('unlock')->assertHasNoErrors()->assertRedirect(route('kids.show', $this->kid));

    expect(cookie()->queued(ConfineToKidMode::COOKIE)->isCleared())->toBeTrue()
        ->and(session()->has(EnsurePinUnlocked::SESSION_UNLOCKED_AT))->toBeTrue();
});

test('five wrong PINs lock the field for five minutes without logging out', function () {
    $page = Livewire::withCookies([ConfineToKidMode::COOKIE => $this->cookie])->test(ExitPage::class);

    foreach (range(1, 5) as $attempt) {
        $page->set('secret', '1111')->call('unlock');
    }

    $page->set('secret', '2468')->call('unlock')->assertSee('Thử lại sau 5 phút')->assertNoRedirect();
    expect(Auth::check())->toBeTrue();

    $this->travel(301)->seconds();
    $page->set('secret', '2468')->call('unlock')->assertRedirect();
});

test('a forgotten PIN is replaced by the account password', function () {
    Livewire::withCookies([ConfineToKidMode::COOKIE => $this->cookie])->test(ExitPage::class)
        ->call('switchMethod')
        ->set('secret', '2468')->call('unlock')->assertHasErrors('secret')
        ->set('secret', 'password')->call('unlock')->assertRedirect(route('kids.show', $this->kid));
});

test('logging in with the password leaves kid mode', function () {
    Auth::attempt(['email' => $this->user->email, 'password' => 'password']);

    expect(cookie()->queued(ConfineToKidMode::COOKIE)->isCleared())->toBeTrue();
});

test('the kid pages are closed outside kid mode', function () {
    $this->get('/be')->assertRedirect(route('kids.index'))->assertCookieExpired(ConfineToKidMode::MARKER_COOKIE);
    $this->withCookie(ConfineToKidMode::COOKIE, '999999|'.$this->kid->id)->get('/be')->assertRedirect(route('kids.index'));
});

test('a deleted profile leaves only the exit page', function () {
    $this->kid->delete();
    $this->withCookie(ConfineToKidMode::COOKIE, $this->cookie);

    $this->get('/be')->assertRedirect(route('kids.play.exit'));
    $this->get('/be/thoat')->assertOk()->assertSee('không còn nữa');
    $this->postJson(route('kids.play.game.ping'))->assertConflict();
});

test('the kid pages load nothing from other sites', function () {
    config(['services.google_analytics.measurement_id' => 'G-TEST']);

    $html = (string) $this->withCookie(ConfineToKidMode::COOKIE, $this->cookie)->get('/be')->getContent();
    preg_match_all('#(?:src|href)="https?://([^/"]+)#', $html, $hosts);

    expect(array_values(array_unique($hosts[1])))->each->toBe(parse_url(config('app.url'), PHP_URL_HOST).(($port = parse_url(config('app.url'), PHP_URL_PORT)) ? ":{$port}" : ''));
    expect($html)->not->toContain('G-TEST');
});
