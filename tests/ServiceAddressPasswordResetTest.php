<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Splicewire\Beam\Accounts\Facades\BeamAccounts;
use Splicewire\Beam\Accounts\Http\Controllers\Api\V1\PasswordResetController;

/*
 * Launch 289 B amend: the password-reset door, like OAuth, reaches an EXISTING account by proving control of its email
 * address, not by knowing its credential. So an address a host reserves for Door::Service gets no reset link, and a reset
 * token for it is refused, while the response stays identical to every other address (enumeration-safe).
 */
beforeEach(function () {
    config(['beam.accounts.doors.service_addresses' => ['Sync@Splicewire.test']]);
    Route::post('t289/password-email', [PasswordResetController::class, 'sendResetLink']);
    Route::post('t289/password-reset', [PasswordResetController::class, 'reset']);
    Route::getRoutes()->refreshNameLookups();
    // The host's broker table (Laravel's default users migration ships it; this package's test schema does not).
    if (! Schema::hasTable('password_reset_tokens')) {
        Schema::create('password_reset_tokens', function (Blueprint $table): void {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }
});

function resettableUser(string $email): Illuminate\Contracts\Auth\Authenticatable
{
    return BeamAccounts::userModel()::query()->forceCreate(['name' => 'Someone', 'email' => $email, 'password' => bcrypt(Str::random(40))]);
}

it('sends no reset link to the reserved service address, with the same response as any other address (289 B)', function () {
    Notification::fake();
    $service = resettableUser('sync@splicewire.test');
    $ada = resettableUser('ada@acme.test');

    $refused = $this->postJson('/t289/password-email', ['email' => 'sync@splicewire.test'])->assertOk();
    $sent = $this->postJson('/t289/password-email', ['email' => 'ada@acme.test'])->assertOk();

    expect($refused->getContent())->toBe($sent->getContent());
    Notification::assertNothingSentTo($service);
    // The control: an ordinary account still gets its one link.
    Notification::assertCount(1);
    expect(Notification::sentNotifications())->toHaveKey(get_class($ada))
        ->and(array_keys(Notification::sentNotifications()[get_class($ada)]))->toBe([(string) $ada->getKey()]);
});

function resetWithBrokerToken(Illuminate\Contracts\Auth\Authenticatable $user): Illuminate\Testing\TestResponse
{
    return test()->postJson('/t289/password-reset', [
        'email' => $user->getAttribute('email'),
        'password' => 'a-new-long-password-1',
        'passwordConfirmation' => 'a-new-long-password-1',
        'token' => Password::broker()->createToken($user),
    ]);
}

it('refuses a reset for the reserved service address even with a valid token (289 B)', function () {
    $service = resettableUser('sync@splicewire.test');
    $before = $service->getAuthPassword();

    resetWithBrokerToken($service)->assertUnprocessable();

    expect($service->fresh()->getAuthPassword())->toBe($before);
});

it('still resets an ordinary account with the same request shape (289 B control)', function () {
    $ada = resettableUser('ada@acme.test');
    $before = $ada->getAuthPassword();

    resetWithBrokerToken($ada)->assertOk();

    expect($ada->fresh()->getAuthPassword())->not->toBe($before);
});
