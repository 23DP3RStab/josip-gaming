<?php

use App\Models\Conversation;
use App\Models\User;
use App\Services\SessionService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

test('user can update status between online, dnd, and offline', function () {
    $user = User::factory()->create(['status' => User::STATUS_ONLINE]);

    $this->actingAs($user)
        ->patch(route('profile.status.update'), ['status' => 'dnd'])
        ->assertRedirect();

    expect($user->fresh()->status)->toBe(User::STATUS_DND);
    expect($user->fresh()->effectiveStatus())->toBe(User::STATUS_DND);

    $this->actingAs($user)
        ->patch(route('profile.status.update'), ['status' => 'offline'])
        ->assertRedirect();

    expect($user->fresh()->status)->toBe(User::STATUS_OFFLINE);
    expect($user->fresh()->effectiveStatus())->toBe(User::STATUS_OFFLINE);

    $this->actingAs($user)
        ->patch(route('profile.status.update'), ['status' => 'invalid'])
        ->assertSessionHasErrors('status');
});

test('effective status drops to offline after inactivity or logout', function () {
    $user = User::factory()->create([
        'status' => User::STATUS_ONLINE,
        'last_seen_at' => now()->subMinutes(5),
    ]);

    expect($user->effectiveStatus())->toBe(User::STATUS_OFFLINE);

    // Authenticated request refreshes last_seen_at via UpdateUserPresence
    $this->actingAs($user)->get(route('dashboard'))->assertOk();
    expect($user->fresh()->effectiveStatus())->toBe(User::STATUS_ONLINE);

    // Logging out clears last_seen_at immediately
    $this->actingAs($user)->post(route('logout'))->assertRedirect('/');
    expect($user->fresh()->last_seen_at)->toBeNull();
    expect($user->fresh()->effectiveStatus())->toBe(User::STATUS_OFFLINE);
});

test('session service parses common browsers and platforms accurately', function () {
    $service = app(SessionService::class);

    $winChrome = $service->parseUserAgent('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36');
    expect($winChrome)->toBe(['browser' => 'Chrome', 'platform' => 'Windows', 'device_type' => 'desktop']);

    $winEdge = $service->parseUserAgent('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36 Edg/130.0.0.0');
    expect($winEdge)->toBe(['browser' => 'Edge', 'platform' => 'Windows', 'device_type' => 'desktop']);

    $iosSafari = $service->parseUserAgent('Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.5 Mobile/15E148 Safari/604.1');
    expect($iosSafari)->toBe(['browser' => 'Safari', 'platform' => 'iOS', 'device_type' => 'mobile']);

    $androidFirefox = $service->parseUserAgent('Mozilla/5.0 (Android 14; Mobile; rv:128.0) Gecko/128.0 Firefox/128.0');
    expect($androidFirefox)->toBe(['browser' => 'Firefox', 'platform' => 'Android', 'device_type' => 'mobile']);
});

test('user can list database sessions, revoke a single other session, and log out all other devices', function () {
    config()->set('session.driver', 'database');

    $user = User::factory()->create(['password' => bcrypt('secret-pass')]);
    $otherUser = User::factory()->create();

    $loginResponse = $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'secret-pass',
    ]);
    $loginResponse->assertRedirect(route('dashboard', absolute: false));

    $cookieName = config('session.cookie');
    $sessionCookie = $loginResponse->getCookie($cookieName, false);
    expect($sessionCookie)->not->toBeNull();

    $currentId = DB::table('sessions')->where('user_id', $user->id)->value('id');
    expect($currentId)->not->toBeNull();

    DB::table('sessions')->insert([
        [
            'id' => 'other-device-1',
            'user_id' => $user->id,
            'ip_address' => '10.0.0.2',
            'user_agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile/15E148 Safari/604.1',
            'payload' => base64_encode('a:0:{}'),
            'last_activity' => now()->subMinutes(5)->timestamp,
        ],
        [
            'id' => 'other-device-2',
            'user_id' => $user->id,
            'ip_address' => '10.0.0.3',
            'user_agent' => 'Mozilla/5.0 (X11; Linux x86_64; rv:128.0) Gecko/20100101 Firefox/128.0',
            'payload' => base64_encode('a:0:{}'),
            'last_activity' => now()->subMinutes(10)->timestamp,
        ],
        [
            'id' => 'someone-elses-session',
            'user_id' => $otherUser->id,
            'ip_address' => '10.0.0.9',
            'user_agent' => 'Mozilla/5.0',
            'payload' => base64_encode('a:0:{}'),
            'last_activity' => now()->timestamp,
        ],
    ]);

    $cookies = [$cookieName => $sessionCookie->getValue()];

    // Profile edit shows all 3 sessions for this user and reports activeSessionsCount = 3
    $this->withUnencryptedCookies($cookies)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Profile/Edit')
            ->has('sessions', 3)
            ->where('auth.activeSessionsCount', 3)
        );

    // Cannot revoke another user's session
    $this->withUnencryptedCookies($cookies)
        ->delete(route('profile.sessions.destroy', 'someone-elses-session'))
        ->assertRedirect()
        ->assertSessionHas('error');
    $this->assertDatabaseHas('sessions', ['id' => 'someone-elses-session']);

    // Cannot revoke current session via single-session endpoint
    $this->withUnencryptedCookies($cookies)
        ->delete(route('profile.sessions.destroy', $currentId))
        ->assertRedirect()
        ->assertSessionHas('error');
    $this->assertDatabaseHas('sessions', ['id' => $currentId]);

    // Can revoke a single other session
    $this->withUnencryptedCookies($cookies)
        ->delete(route('profile.sessions.destroy', 'other-device-1'))
        ->assertRedirect()
        ->assertSessionHas('success');
    $this->assertDatabaseMissing('sessions', ['id' => 'other-device-1']);
    $this->assertDatabaseHas('sessions', ['id' => 'other-device-2']);

    // Log out all other devices rejects wrong password
    $this->withUnencryptedCookies($cookies)
        ->delete(route('profile.sessions.destroy-others'), ['password' => 'wrong-password'])
        ->assertSessionHasErrors('password');
    $this->assertDatabaseHas('sessions', ['id' => 'other-device-2']);

    // Log out all other devices succeeds with correct password
    $this->withUnencryptedCookies($cookies)
        ->delete(route('profile.sessions.destroy-others'), ['password' => 'secret-pass'])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('sessions', ['id' => 'other-device-2']);
    $this->assertDatabaseHas('sessions', ['id' => $currentId]);
    $this->assertDatabaseHas('sessions', ['id' => 'someone-elses-session']);
});

test('login without stay logged in sets a session-only cookie and forgets stale recaller cookies', function () {
    config()->set('session.driver', 'database');

    $user = User::factory()->create([
        'password' => bcrypt('secret-pass'),
        'remember_token' => null,
    ]);
    $recallerName = Auth::guard('web')->getRecallerName();

    $response = $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'secret-pass',
        'remember' => false,
    ]);

    $response->assertRedirect(route('dashboard', absolute: false));

    $sessionCookie = $response->getCookie(config('session.cookie'), false);
    expect($sessionCookie)->not->toBeNull();
    expect($sessionCookie->getExpiresTime())->toBe(0);

    $recallerCookie = $response->getCookie($recallerName, false);
    expect($recallerCookie)->not->toBeNull();
    expect($recallerCookie->getExpiresTime())->toBeLessThan(time());
    expect($user->fresh()->remember_token)->toBeNull();
});

test('login with stay logged in sets a 30-day remember cookie and normal logout keeps other devices token intact', function () {
    config()->set('session.driver', 'database');

    $user = User::factory()->create(['password' => bcrypt('secret-pass')]);
    $recallerName = Auth::guard('web')->getRecallerName();

    $loginResponse = $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'secret-pass',
        'remember' => true,
    ]);

    $loginResponse->assertRedirect(route('dashboard', absolute: false));

    $recallerCookie = $loginResponse->getCookie($recallerName, false);
    expect($recallerCookie)->not->toBeNull();
    $secondsUntilExpiry = $recallerCookie->getExpiresTime() - time();
    expect($secondsUntilExpiry)->toBeGreaterThan(29 * 86400);
    expect($secondsUntilExpiry)->toBeLessThan(31 * 86400);

    $originalToken = $user->fresh()->remember_token;
    expect($originalToken)->not->toBeNull();

    $cookieName = config('session.cookie');
    $sessionCookie = $loginResponse->getCookie($cookieName, false);

    $logoutResponse = $this->withUnencryptedCookies([
        $cookieName => $sessionCookie->getValue(),
        $recallerName => $recallerCookie->getValue(),
    ])->post(route('logout'));

    $logoutResponse->assertRedirect('/');
    $this->assertGuest();
    expect($user->fresh()->remember_token)->toBe($originalToken);
});

test('background poll endpoints do not re-emit unchanged session cookies and reject cleared cookies', function () {
    config()->set('session.driver', 'database');

    $user = User::factory()->create(['password' => bcrypt('secret-pass')]);
    $conversation = Conversation::create([
        'type' => Conversation::TYPE_LOBBY,
        'game_name' => 'Valorant',
        'status' => Conversation::STATUS_ACTIVE,
        'expires_at' => now()->addHours(12),
    ]);
    $conversation->users()->attach($user->id);

    $loginResponse = $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'secret-pass',
    ]);
    $loginResponse->assertRedirect(route('dashboard', absolute: false));

    $cookieName = config('session.cookie');
    $sessionCookie = $loginResponse->getCookie($cookieName, false);
    $xsrfCookie = $loginResponse->getCookie('XSRF-TOKEN', false);
    $cookies = [
        $cookieName => $sessionCookie->getValue(),
        'XSRF-TOKEN' => $xsrfCookie->getValue(),
    ];

    // Queue poll omits unchanged session & XSRF Set-Cookie headers
    $queuePoll = $this->withCredentials()->withUnencryptedCookies($cookies)->getJson(route('queue.status'));
    $queuePoll->assertOk();
    expect($queuePoll->getCookie($cookieName, false))->toBeNull();
    expect($queuePoll->getCookie('XSRF-TOKEN', false))->toBeNull();

    // Chat poll omits unchanged session & XSRF Set-Cookie headers
    $chatPoll = $this->withCredentials()->withUnencryptedCookies($cookies)->getJson(route('chat.poll', $conversation));
    $chatPoll->assertOk();
    expect($chatPoll->getCookie($cookieName, false))->toBeNull();
    expect($chatPoll->getCookie('XSRF-TOKEN', false))->toBeNull();

    // Normal full page navigation still emits session cookie normally
    $normalPage = $this->withUnencryptedCookies($cookies)->get(route('dashboard'));
    $normalPage->assertOk();
    expect($normalPage->getCookie($cookieName, false))->not->toBeNull();
    $inertiaVersion = $normalPage->inertiaPage()['version'] ?? '';

    // Global 3s Inertia auth reload omits unchanged session & XSRF Set-Cookie headers
    $authPoll = $this->withUnencryptedCookies($cookies)
        ->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => (string) $inertiaVersion,
            'X-Inertia-Partial-Component' => 'Dashboard',
            'X-Inertia-Partial-Data' => 'auth',
        ])
        ->get(route('dashboard'));
    $authPoll->assertOk();
    expect($authPoll->getCookie($cookieName, false))->toBeNull();
    expect($authPoll->getCookie('XSRF-TOKEN', false))->toBeNull();

    // Without session cookie (cleared in browser), polls reject with 401
    auth()->logout();
    $this->withCredentials(false)->getJson(route('queue.status'))->assertUnauthorized();
    $this->withCredentials(false)->getJson(route('chat.poll', $conversation))->assertUnauthorized();
});
