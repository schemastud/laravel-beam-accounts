<?php

namespace Splicewire\Beam\Accounts\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;

/**
 * `beam.accounts /users` (generated with {@see BeamAccountsSection}).
 */
class BeamAccountsUsersConfig extends Data
{
    public function __construct(
        #[Title('Scope'), Description('Restricts the user records visible to the account resource.'), ConfigKey]
        public mixed $scope,
    ) {
    }
}
