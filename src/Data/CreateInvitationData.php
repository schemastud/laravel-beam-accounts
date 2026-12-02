<?php

namespace Splicewire\Beam\Accounts\Data;

use Spatie\LaravelData\Attributes\Validation\Email;
use Spatie\LaravelData\Attributes\Validation\In;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Splicewire\Beam\Accounts\Enums\Role;
use Splicewire\Beam\Data\BeamData;
use Splicewire\Beam\Write\Contracts\MapsToModelAttributes;

/**
 * The `editData` escape hatch for the Invitations resource (Frame OS ticket 20 — promoted from
 * tower's `Splicewire\Tower\Data\Frame\CreateInvitationData`) — the invite create input
 * (`email` + `role`). `role` is validated against the invitable subset of the beam-accounts
 * `Role` enum (owner excluded — invite-excludes-owner as a constraint over the one enum, not a
 * second list). The resource's `prepare` enforces the owner/admin authorization on top.
 */
#[TypeScript]
class CreateInvitationData extends BeamData implements MapsToModelAttributes
{
    public function __construct(
        #[Required, Email]
        public string $email,
        #[In(Role::INVITABLE)]
        public string $role = 'member',
    ) {}

    /**
     * The write map: both fields share their column's name and the resource only creates, so the map is the
     * two of them, always. `email` is read at write time on purpose: {@see InvitationData::prepare()} rewrites
     * it to the stored spelling on a re-invite before the writer asks for this map. `team_id`, `token` and
     * `invited_by` are prepare()'s, never the caller's.
     *
     * @return array<string, mixed>
     */
    public function toModelAttributes(): array
    {
        return [
            'email' => $this->email,
            'role' => $this->role,
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function invitableRoles(): array
    {
        return Role::invitableValues();
    }
}
