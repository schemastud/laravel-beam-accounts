<?php

namespace Splicewire\Beam\Accounts\Authorization;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use Rushing\PermissionCascade\Authorization\DecisionNames;
use Splicewire\Beam\Accounts\Concerns\WiresAuthorization;
use Splicewire\Beam\Accounts\Http\Controllers\Api\V1\ProfileController;

/**
 * The self-service profile save (`PATCH me`, {@see ProfileController::update()}), declared as an ability (launch 296,
 * APP-08b) so a host's `http.ungated-write` audit sees the rule the handler applied by construction: a principal edits
 * their own profile and nobody else's. Nobody grants it; it is not a new authority.
 *
 * A defined ability, NOT `UserPolicy::update`: that policy also answers for central Root editing anyone, and under a
 * scoped token its Root arm is narrowed by its own rule. The profile save has no Root arm, so it asks this narrower
 * question and leaves UserPolicy's semantics alone.
 *
 * Under a scoped credential the decision is admitted by exactly the names the handler asked before this ability
 * existed, {@see ProfileController::decisionNames()} (`user.update` or `user.{id}.update` for the configured user
 * model), registered in the cascade's {@see DecisionNames} as a closure over the subject. A closure names one call's
 * arguments, so the widest token set is offered no new name. The ability has no dot, so the scope gate reads it as a
 * decision, not as a permission name.
 *
 * Registered by {@see WiresAuthorization}.
 */
class OwnProfile
{
    public const ABILITY = 'updateOwnProfile';

    public static function register(DecisionNames $names): void
    {
        Gate::define(self::ABILITY, [self::class, 'update']);

        $names->name(self::ABILITY, fn (array $arguments): array => ($arguments[0] ?? null) instanceof Authenticatable
            ? ProfileController::decisionNames($arguments[0])
            : []);
    }

    /** Only the principal whose profile it is. A tenant mirror shares its central user's key, so keys are compared. */
    public function update(?Authenticatable $actor, Authenticatable $profile): bool
    {
        return $actor !== null && (string) $actor->getAuthIdentifier() === (string) $profile->getAuthIdentifier();
    }
}
