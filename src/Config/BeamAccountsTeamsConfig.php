<?php

namespace Splicewire\Beam\Accounts\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;

/**
 * `beam.accounts /teams` (generated with {@see BeamAccountsSection}).
 */
class BeamAccountsTeamsConfig extends Data
{
    public function __construct(
        #[Title('Resolver'), Description('Resolver used to determine the current team.'), ConfigKey]
        public mixed $resolver,
        #[Title('Model'), Description('Team model used by the account package.'), ConfigKey]
        public mixed $model,
        #[Title('Pages'), Description('Enables package-provided team pages.'), ConfigKey(env: 'BEAM_ACCOUNTS_TEAM_PAGES')]
        public bool $pages,
    ) {
    }
}
