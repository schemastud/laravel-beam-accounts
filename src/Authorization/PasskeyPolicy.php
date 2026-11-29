<?php

namespace Splicewire\Beam\Accounts\Authorization;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Laravel\Passkeys\Passkey;
use Rushing\PermissionCascade\Contracts\NamesDecisions;
use Splicewire\Beam\Accounts\Concerns\WiresAuthorization;
use Splicewire\Beam\Accounts\Http\Controllers\Api\V1\PasskeyController;

/**
 * The authorization for passkeys (WebAuthn credentials): self-service, one rule. Any signed-in principal registers its
 * own, and only the principal a passkey belongs to (`user_id`) renames or removes it. It declares, as an ability, the
 * rule {@see PasskeyController} already applied by hand, so a host's `http.ungated-write` audit sees it (launch 296,
 * APP-08b). Nobody grants it; a passkey is a sign-in method for the account that holds it, never an authority over
 * anyone else's.
 *
 * A PLAIN policy, as {@see TokenPolicy} is and for the same reason: the rule is row-conditional, so it stays out of
 * {@see RolePermissions::policedModels()}, whose uniform tiering would hand every member a class-level `view` over a
 * table holding every user's credentials.
 *
 * Registered by {@see WiresAuthorization} against the CONFIGURED passkey model (`Passkeys::passkeyModel()`), only when
 * the host has bound no policy of its own.
 */
class PasskeyPolicy implements NamesDecisions
{
    /** Listing passkeys is listing YOUR passkeys: the controller reads `$user->passkeys()`. */
    public function viewAny(?Authenticatable $user): bool
    {
        return $user !== null;
    }

    public function view(?Authenticatable $user, Model $passkey): bool
    {
        return $this->owns($user, $passkey);
    }

    /** Register a passkey for yourself. */
    public function create(?Authenticatable $user): bool
    {
        return $user !== null;
    }

    /** Rename one of your own passkeys. */
    public function update(?Authenticatable $user, Model $passkey): bool
    {
        return $this->owns($user, $passkey);
    }

    /** Remove one of your own passkeys. */
    public function delete(?Authenticatable $user, Model $passkey): bool
    {
        return $this->owns($user, $passkey);
    }

    /**
     * Under a scoped credential this decision is admitted by the SAME names the controller's own scope check asks
     * (`passkey.{verb}`, or `passkey.{id}.{verb}` for one credential; {@see PasskeyController::decisionNames()}), so
     * declaring the ability changes nothing for a scoped token and offers no new name. `viewAny` is `passkey.view`.
     */
    public function decisionNames(string $ability, array $arguments): ?array
    {
        $verb = $ability === 'viewAny' ? 'view' : $ability;

        if (! in_array($verb, ['view', 'create', 'update', 'delete'], true)) {
            return null;
        }

        $subject = $arguments[0] ?? null;

        return PasskeyController::decisionNames($verb, $subject instanceof Passkey ? $subject : null);
    }

    protected function owns(?Authenticatable $user, Model $passkey): bool
    {
        return $user !== null && (string) $passkey->getAttribute('user_id') === (string) $user->getAuthIdentifier();
    }
}
