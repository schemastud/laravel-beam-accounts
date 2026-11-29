<?php

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Rushing\PermissionCascade\Authorization\CredentialScopeGate;
use Rushing\PermissionCascade\Authorization\DecisionNames;
use Splicewire\Beam\Accounts\Http\Controllers\Api\V1\ProfileController;
use Splicewire\Beam\Accounts\Tests\Fixtures\User;
use Splicewire\Beam\Http\UngatedWrites;

/*
 * The self-service profile save (`PATCH me`) asks a declared ability in its handler (launch 296, APP-08b), so a host's
 * `http.ungated-write` audit sees that it writes only the caller. The rule is the one the handler already applied by
 * construction: the caller edits their own profile, nobody else's. Under a scoped token it is admitted by exactly the
 * names the handler asks today (`ProfileController::decisionNames()`); `UserPolicy`, and its Root arm, are not asked.
 */

function profileUser(string $id): User
{
    $user = (new User)->forceFill(['id' => $id, 'name' => 'Ada', 'email' => "{$id}@example.test"]);
    $user->exists = true;

    return $user;
}

it('lists no self-service profile write as ungated', function () {
    Route::prefix('api/v1')->name('api.v1.')->middleware(['auth:sanctum'])->group(fn () => Route::splicewireAccountsMeV1());
    Route::getRoutes()->refreshNameLookups();

    $meWrites = array_filter(
        array_keys(app(UngatedWrites::class)->find()),
        fn (string $id) => str_ends_with($id, ' api/v1/me'),
    );

    expect(array_values($meWrites))->toBe([]);
});

it('lets a principal save only their own profile', function () {
    $self = profileUser('self-id');
    $other = profileUser('other-id');

    expect(Gate::forUser($self)->allows('updateOwnProfile', [$self]))->toBeTrue()
        ->and(Gate::forUser($self)->allows('updateOwnProfile', [$other]))->toBeFalse();
});

it('names the decision for a scoped token as the handler does today, and offers no new name', function () {
    $self = profileUser('self-id');
    $scope = app(CredentialScopeGate::class);

    expect($scope->namesFor('updateOwnProfile', [$self]))->toBe(ProfileController::decisionNames($self))
        ->and(app(DecisionNames::class)->registeredFor('updateOwnProfile'))->toBe([]);
});
