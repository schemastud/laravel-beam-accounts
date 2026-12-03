<?php

namespace Splicewire\Beam\Accounts\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;

/**
 * `beam.accounts /oidc` (generated with {@see BeamAccountsSection}).
 */
class BeamAccountsOidcConfig extends Data
{
    public function __construct(
        #[Title('Enabled'), Description('Enables the OpenID Connect issuer endpoints.'), ConfigKey(env: 'ACCOUNT_OIDC_ENABLED')]
        public bool|string $enabled,
        #[Title('Issuer'), Description('Tower\'s issuer URL — must be the real, publicly-reachable HTTPS origin a federation consumer\'s own outbound fetch of `{issuer}/.well-known/openid-configuration` resolves against. Defaults to APP_URL; override only if the issuer must differ (e.g. a dedicated subdomain).'), ConfigKey(env: 'ACCOUNT_OIDC_ISSUER')]
        public string $issuer,
        #[Title('Signing key path'), Description('Where the RSA signing keypair lives on disk. Outside the webroot and outside any publish-only stub estate — this is host-generated secret material, never shipped by the package and never checked in.'), ConfigKey(env: 'ACCOUNT_OIDC_SIGNING_KEY_PATH')]
        public string $signing_key_path,
    ) {
    }
}
