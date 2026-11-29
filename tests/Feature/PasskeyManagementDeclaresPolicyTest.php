<?php

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Laravel\Passkeys\Passkey;
use Laravel\Passkeys\Passkeys;
use Rushing\PermissionCascade\Authorization\CredentialScopeGate;
use Splicewire\Beam\Accounts\Http\Controllers\Api\V1\PasskeyController;
use Splicewire\Beam\Accounts\Tests\Fixtures\User;
use Splicewire\Beam\Http\UngatedWrites;

/*
 * Passkey management asks a declared ability, beam-accounts' `PasskeyPolicy`, in each write handler (launch 296,
 * APP-08b), so a host's `http.ungated-write` audit sees what the verbs enforce. The rule is the one the handlers already
 * applied by hand: any signed-in principal registers a passkey, and only its owner renames or removes one. Nobody grants
 * it, so it is not a new authority.
 */

function passkeyFor(string $userId): Passkey
{
    $passkey = (new (Passkeys::passkeyModel()))->forceFill(['id' => 7, 'user_id' => $userId, 'name' => 'laptop']);
    $passkey->exists = true;

    return $passkey;
}

function signedIn(string $id): User
{
    return (new User)->forceFill(['id' => $id]);
}

it('lists no passkey-management write as ungated', function () {
    Route::prefix('api/v1')->name('api.v1.')->middleware(['auth:sanctum'])->group(fn () => Route::splicewireAccountsSessionV1());
    Route::getRoutes()->refreshNameLookups();

    $passkeyWrites = array_filter(
        array_keys(app(UngatedWrites::class)->find()),
        fn (string $id) => str_contains($id, 'passkeys'),
    );

    expect(array_values($passkeyWrites))->toBe([]);
});

it('binds the passkey policy to the configured passkey model', function () {
    expect(Gate::getPolicyFor(Passkeys::passkeyModel()))->not->toBeNull();
});

it('lets any signed-in principal register, and only the owner rename or remove', function () {
    $owner = signedIn('owner-id');
    $other = signedIn('other-id');
    $passkey = passkeyFor('owner-id');

    expect(Gate::forUser($owner)->allows('create', Passkeys::passkeyModel()))->toBeTrue()
        ->and(Gate::forUser($other)->allows('create', Passkeys::passkeyModel()))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('update', $passkey))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('delete', $passkey))->toBeTrue()
        ->and(Gate::forUser($other)->allows('update', $passkey))->toBeFalse()
        ->and(Gate::forUser($other)->allows('delete', $passkey))->toBeFalse();
});

it('admits a scoped token by the names the controller already asks, and offers no new one', function () {
    $passkey = passkeyFor('owner-id');
    $scope = app(CredentialScopeGate::class);

    expect($scope->namesFor('update', [$passkey]))->toBe(PasskeyController::decisionNames('update', $passkey))
        ->and($scope->namesFor('delete', [$passkey]))->toBe(PasskeyController::decisionNames('delete', $passkey))
        ->and($scope->namesFor('create', [Passkeys::passkeyModel()]))->toBe(['passkey.create']);

    $offered = array_values(array_filter($scope->offerableNames(), fn (string $name) => str_starts_with($name, 'passkey')));
    sort($offered);
    $expected = PasskeyController::NAMES;
    sort($expected);

    expect($offered)->toBe($expected);
});
