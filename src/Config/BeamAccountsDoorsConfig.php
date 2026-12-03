<?php

namespace Splicewire\Beam\Accounts\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Schemastud\DataSchemas\Attributes\ArrayItems;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;

/**
 * `beam.accounts /doors` (generated with {@see BeamAccountsSection}).
 */
class BeamAccountsDoorsConfig extends Data
{
    public function __construct(
        #[Title('Registration'), Description('Undeclared (null): the host\'s own Fortify feature list stands, and the package\'s registration action admits nobody. Declare \'open\' or \'closed\' (ACCOUNT_REGISTRATION) to let the policy set Fortify\'s registration feature.'), ConfigKey(env: 'ACCOUNT_REGISTRATION')]
        public ?string $registration,
        #[Title('OAuth'), Description('Controls OAuth account sign-in and account creation.'), ConfigKey]
        public BeamAccountsDoorsOauthConfig $oauth,
        #[Title('Operator'), Description('Allows an operator to create accounts through the operator door.'), ConfigKey]
        public bool $operator,
        #[Title('Service addresses'), Description('Addresses reserved for the service door (launch 289): a machine identity a host provisions through Door::Service. Every other door refuses them, so no person registers, signs up or is invited as one.'), ConfigKey, ArrayItems('string')]
        public array $service_addresses,
    ) {
    }
}
