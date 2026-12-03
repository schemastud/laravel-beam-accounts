<?php

namespace Splicewire\Beam\Accounts\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;

/**
 * `beam.accounts /impersonation` (generated with {@see BeamAccountsSection}).
 */
class BeamAccountsImpersonationConfig extends Data
{
    public function __construct(
        #[Title('Table'), Description('The table backing ImpersonationEvent. Null ⇒ `beam_impersonation_events` via the beam table-prefix seam.'), ConfigKey]
        public mixed $table,
        #[Title('Ability'), Description('There is NO `staff_ability` key here, and that is deliberate. "This account is STAFF" — the fact UserPolicy uses to refuse impersonating a peer operator — is `entitlement:os.operate`, hardcoded in the policy.'), ConfigKey]
        public string $ability,
    ) {
    }
}
