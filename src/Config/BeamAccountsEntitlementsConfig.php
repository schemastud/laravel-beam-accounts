<?php

namespace Splicewire\Beam\Accounts\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Schemastud\DataSchemas\Attributes\ArrayItems;
use Schemastud\DataSchemas\Attributes\MapValues;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;
use Splicewire\Beam\Enums\ConfigTier;

/**
 * `beam.accounts /entitlements` (generated with {@see BeamAccountsSection}).
 */
class BeamAccountsEntitlementsConfig extends Data
{
    public function __construct(
        /** @var array<string, list<string>> */
        #[Title('Bundles'), Description('Named entitlement bundles stored by \Splicewire\Beam\Accounts\Entitlements\BundleRegistry; each value is a list of entitlement names.'), ConfigKey(ceiling: ConfigTier::Host), MapValues('array')]
        public array $bundles,
        #[Title('Realm grantable'), Description('The realm-root lookup port (Entitlements\Contracts\RealmGrantable) DefaultEntitlementResolver\'s grant cascade rides — unbound by default (null-default discipline, ADR-0009): with no realm roots to resolve, the cascade grants nothing.'), ConfigKey]
        public mixed $realm_grantable,
        #[Title('Grantees'), Description('Selects and authorizes records whose access grants are read on behalf of a principal. The resolver trusts returned records, so a host source must exclude member-equivalent seats. Missing in an older published nested config falls back to TeamGranteeSource; explicit null opts out.'), ConfigKey]
        public ?string $grantees,
        #[Title('Plan'), Description('tutorial-dx 04: where the principal\'s PLAN lives, read by the default module resolver (Entitlements\ModuleEntitlementResolver: realm defaults ∪ bundle(plan) ∪ grants).'), ConfigKey]
        public mixed $plan,
        #[Title('Plan default'), Description('The bundle a principal with no plan composes (null: none).'), ConfigKey]
        public mixed $plan_default,
        #[Title('Grants'), Description('Derived grants: Entitlements\GrantSource classes, each declaring its keys statically.'), ConfigKey, ArrayItems('string')]
        public array $grants,
    ) {
    }
}
