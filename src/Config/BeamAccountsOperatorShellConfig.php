<?php

namespace Splicewire\Beam\Accounts\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Schemastud\DataSchemas\Attributes\MapValues;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;

/**
 * `beam.accounts /operator_shell` (generated with {@see BeamAccountsSection}).
 */
class BeamAccountsOperatorShellConfig extends Data
{
    public function __construct(
        #[Title('Enabled'), Description('Enables the package operator home page.'), ConfigKey]
        public bool $enabled,
        /** @var array<string, string|false> */
        #[Title('Areas'), Description('Named operator routes and their configured navigation labels.'), ConfigKey, MapValues(['string', 'boolean'])]
        public array $areas,
        #[Title('Developer note'), Description('Shows the developer note at the bottom of the operator home page.'), ConfigKey]
        public bool $developer_note,
    ) {
    }
}
