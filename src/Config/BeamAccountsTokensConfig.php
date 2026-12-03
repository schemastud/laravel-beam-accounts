<?php

namespace Splicewire\Beam\Accounts\Config;

use Schemastud\DataSchemas\Attributes\ArrayItems;
use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\MapValues;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Accounts\Tokens\TokenKind;
use Splicewire\Beam\Config\Attributes\ConfigKey;
use Splicewire\Beam\Enums\ConfigTier;

/**
 * `beam.accounts /tokens` (generated with {@see BeamAccountsSection}).
 */
class BeamAccountsTokensConfig extends Data
{
    public function __construct(
        #[Title('Model'), Description('Personal access token model used by account token endpoints.'), ConfigKey]
        public mixed $model,
        #[Title('Scope'), Description('A PHP callable (Builder, ?Authenticatable): Builder that limits the personal access tokens visible to the acting principal.'), ConfigKey]
        public mixed $scope,
        #[Title('Connection'), Description('The connection `personal_access_tokens` lives on. null = the app default, which is the only answer a non-tenanted host can use. A tenanted host whose tokens live on the shared central database sets \'central\' here.'), ConfigKey]
        public mixed $connection,
        /** @var array<string, class-string<TokenKind>> */
        #[Title('Kinds'), Description('Named token-kind classes stored by TokenKindRegistry and consumed by MachineTokenIssuer.'), ConfigKey(ceiling: ConfigTier::Host), MapValues('string')]
        public array $kinds,
        #[Title('Decision name sources'), Description('Contracts\DecisionNameSource classes whose names join a user\'s permission snapshot in the widest set a token can be scoped to (Tokens\WidestTokenScope).'), ConfigKey, ArrayItems('string')]
        public array $decision_name_sources,
    ) {
    }
}
